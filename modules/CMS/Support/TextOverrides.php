<?php

namespace Modules\CMS\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\CMS\Models\TextOverride;

/**
 * Makes every hard-coded string, image, page title and meta description of the public site
 * editable from the admin without touching Blade files.
 *
 * The page keeps its built-in text as the default. This service walks the rendered HTML,
 * records each text node / alt / placeholder / title / meta description / image source it
 * finds (admin: Content -> Page text), and swaps in any replacement an editor has saved.
 */
class TextOverrides
{
    public const MAP_KEY = 'delta.text.map';

    public const KNOWN_KEY = 'delta.text.known';

    /** Text-like attributes and the kind they are stored under. */
    protected const ATTRS = ['alt' => 'alt', 'placeholder' => 'placeholder', 'aria-label' => 'text', 'data-bn' => 'text', 'title' => 'text'];

    protected const META_KINDS = [
        'description' => 'description', 'og:description' => 'description', 'twitter:description' => 'description',
        'og:title' => 'title', 'twitter:title' => 'title', 'og:image' => 'image', 'twitter:image' => 'image',
    ];

    /** @return array<string, string> hash => replacement */
    public function map(): array
    {
        return Cache::rememberForever(self::MAP_KEY, fn () => TextOverride::query()
            ->whereNotNull('replacement')->where('replacement', '!=', '')->pluck('replacement', 'hash')->all());
    }

    /** @return array<string, int> */
    public function known(): array
    {
        return Cache::rememberForever(self::KNOWN_KEY, fn () => array_flip(TextOverride::query()->pluck('hash')->all()));
    }

    public static function flush(): void
    {
        Cache::forget(self::MAP_KEY);
        Cache::forget(self::KNOWN_KEY);
    }

    public static function hash(string $kind, string $original): string
    {
        return sha1($kind.'|'.$original);
    }

    public static function normalise(string $raw): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /**
     * Walk the HTML; $handler(kind, original, hash) returns a replacement string or null.
     *
     * @param  callable(string, string, string): ?string  $handler
     */
    public function transform(string $html, callable $handler): string
    {
        // <!--user-->...<!--/user--> holds people's own words (names, posts, comments): never recorded or replaced.
        $chunks = preg_split('/(<!--user-->.*?<!--\/user-->|<script\b.*?<\/script>|<style\b.*?<\/style>|<!--.*?-->|<textarea\b.*?<\/textarea>|<pre\b.*?<\/pre>|<svg\b.*?<\/svg>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($chunks === false) {
            return $html;
        }

        foreach ($chunks as $i => $chunk) {
            if ($i % 2 === 0 && $chunk !== '') {
                $chunks[$i] = $this->transformMarkup($chunk, $handler);
            }
        }

        return implode('', $chunks);
    }

    protected function transformMarkup(string $markup, callable $handler): string
    {
        $parts = preg_split('/(<[^>]+>)/', $markup, -1, PREG_SPLIT_DELIM_CAPTURE);
        $inTitle = false;

        foreach ($parts as $i => $part) {
            if ($part === '') {
                continue;
            }

            if ($i % 2 === 1) { // a tag
                if (preg_match('/^<title\b/i', $part)) {
                    $inTitle = true;
                } elseif (preg_match('/^<\/title/i', $part)) {
                    $inTitle = false;
                }
                $parts[$i] = $this->transformTag($part, $handler);

                continue;
            }

            if (! preg_match('/^(\s*)(.*?)(\s*)$/su', $part, $m)) {
                continue;
            }

            $original = self::normalise($m[2]);

            if ($original === '' || ! preg_match('/\p{L}/u', $original)) {
                continue;
            }

            $kind = $inTitle ? 'title' : 'text';
            $replacement = $handler($kind, $original, self::hash($kind, $original));

            if ($replacement !== null) {
                $parts[$i] = $m[1].e($replacement).$m[3];
            }
        }

        return implode('', $parts);
    }

    protected function transformTag(string $tag, callable $handler): string
    {
        if (! preg_match('/^<([a-z0-9]+)\b/i', $tag, $nameMatch)) {
            return $tag;
        }

        $name = strtolower($nameMatch[1]);
        $metaKind = null;

        if ($name === 'meta' && preg_match('/\b(?:name|property)="([^"]+)"/i', $tag, $k)) {
            $metaKind = self::META_KINDS[strtolower($k[1])] ?? null;
        }

        return preg_replace_callback('/(\s)([a-zA-Z:-]+)="([^"]*)"/', function ($m) use ($name, $metaKind, $handler) {
            $attr = strtolower($m[2]);
            $kind = null;

            if (isset(self::ATTRS[$attr])) {
                $kind = self::ATTRS[$attr];
            } elseif ($attr === 'content' && $metaKind) {
                $kind = $metaKind;
            } elseif ($attr === 'src' && $name === 'img') {
                $kind = 'image';
            }

            if ($kind === null) {
                return $m[0];
            }

            $original = self::normalise($m[3]);

            if ($original === '' || str_starts_with($original, 'data:') || ($kind !== 'image' && ! preg_match('/\p{L}/u', $original))) {
                return $m[0];
            }

            $replacement = $handler($kind, $original, self::hash($kind, $original));

            return $replacement === null ? $m[0] : $m[1].$m[2].'="'.e($replacement).'"';
        }, $this->transformIconLink($tag, $name, $handler)) ?? $tag;
    }

    /** <link rel="icon" href="..."> counts as an image (favicon). */
    protected function transformIconLink(string $tag, string $name, callable $handler): string
    {
        if ($name !== 'link' || ! preg_match('/\brel="[^"]*icon[^"]*"/i', $tag)) {
            return $tag;
        }

        return preg_replace_callback('/(\shref=")([^"]*)(")/i', function ($m) use ($handler) {
            $original = self::normalise($m[2]);
            $original = preg_replace('/\?v=\d+$/', '', $original);
            $replacement = $handler('image', $original, self::hash('image', $original));

            return $replacement === null ? $m[0] : $m[1].e($replacement).$m[3];
        }, $tag) ?? $tag;
    }

    /** Replace text with saved overrides (cheap no-op when there are none). */
    public function apply(string $html): string
    {
        $map = $this->map();

        return $map === [] ? $html : $this->transform($html, fn ($kind, $original, $hash) => $map[$hash] ?? null);
    }

    /**
     * Apply overrides and remember any text not seen before.
     *
     * @return array{0: string, 1: int} the HTML and how many new strings were recorded
     */
    public function applyAndRecord(string $html, string $page, string $locale): array
    {
        $map = $this->map();
        $found = [];

        $out = $this->transform($html, function ($kind, $original, $hash) use (&$found, $map) {
            $found[$hash] = [$kind, $original];

            return $map[$hash] ?? null;
        });

        $new = array_diff_key($found, $this->known());

        if ($new !== []) {
            $now = now();
            $rows = [];

            foreach ($new as $hash => [$kind, $original]) {
                $rows[] = ['hash' => $hash, 'kind' => $kind, 'locale' => $locale, 'original' => $original, 'page' => $page, 'created_at' => $now, 'updated_at' => $now];
            }

            foreach (array_chunk($rows, 100) as $chunk) {
                DB::table('text_overrides')->insertOrIgnore($chunk);
            }

            Cache::forget(self::KNOWN_KEY);
        }

        return [$out, count($new)];
    }
}
