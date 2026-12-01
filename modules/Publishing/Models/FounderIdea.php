<?php

namespace Modules\Publishing\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * The founder's own ideas, shown in their own section on the Ideas page. They did not come
 * through the idea form, so they never carry a receipt, a score or a stage. The registration date is the
 * founder's own; the fingerprint is a real SHA-256 of the text, always shown with the day it was made.
 */
class FounderIdea extends Model
{
    /** Every one of these must be filled in before an idea shows in that language. The credit is never left out. */
    public const NEEDED = ['name', 'tagline', 'solution', 'credit'];

    /** The section's wording. The Bangla wording is in Admin > Settings (founder_bn_...). */
    public const WORDING = [
        'eyebrow' => 'Founder',
        'title' => 'Ideas from our founder',
        'lead' => 'These are separate from submitted ideas. They did not go through our idea form, so they have no score or receipt. The founder gave the registration dates.',
        'problem' => 'Problem',
        'idea' => 'Idea',
        'result' => 'Result',
        'credit' => 'Idea owner',
        'registered' => 'Registered (date from founder)',
        'fingerprint' => 'SHA-256 fingerprint',
        'made' => 'Fingerprint made on',
        'source' => 'See the exact text it was made from',
    ];

    /** Bhaba Jay's own logo file, which needs its own background colour. */
    public const BHABA_JAY_LOGO = 'images/ideas/bhaba-jay-reverse.svg';

    /** What the fingerprint covers, in this order. */
    public const FINGERPRINTED = ['Idea' => 'name', 'Summary' => 'tagline', 'Problem' => 'problem', 'Details' => 'solution',
        'Result' => 'status', 'Owner' => 'credit', 'Registered (date from founder)' => 'registered'];

    // The fingerprint and its date are never typed in: they are made when the text is saved.
    protected $fillable = [
        'slug', 'name', 'name_bn', 'tagline', 'tagline_bn', 'credit', 'credit_bn', 'registered', 'registered_bn', 'status', 'status_bn',
        'problem', 'problem_bn', 'solution', 'solution_bn', 'link_url', 'link_label', 'link_label_bn',
        'logo_path', 'sort_order', 'is_published',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'fingerprinted_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $idea) {
            $new = hash('sha256', $idea->fingerprintText());
            if ($idea->fingerprint !== $new) {
                $idea->fingerprint = $new;
                $idea->fingerprinted_at = now();
            }
        });
    }

    /** The exact text behind the fingerprint: UTF-8, one line each, no line break at the end. */
    public function fingerprintText(): string
    {
        $lines = [];
        foreach (self::FINGERPRINTED as $label => $column) {
            $value = trim((string) preg_replace('/\s+/u', ' ', (string) $this->getAttribute($column)));
            if ($value !== '') {
                $lines[] = $label.': '.$value;
            }
        }

        return implode("\n", $lines);
    }

    /**
     * The section's wording in this language, or null while any of it is missing. On the Bangla page that
     * includes 'hero' and 'meta', because the page's own intro must then say "submitted ideas" too.
     *
     * @return array<string, string>|null
     */
    public static function wording(string $locale): ?array
    {
        if ($locale !== 'bn') {
            return self::WORDING;
        }

        $words = [];
        foreach ([...array_keys(self::WORDING), 'hero', 'meta'] as $key) {
            $words[$key] = trim((string) setting('founder_bn_'.$key));
        }

        return in_array('', $words, true) ? null : $words;
    }

    /** Published ideas that are written in this language (no English on Bangla pages). */
    public static function shownIn(string $locale): Collection
    {
        if (self::wording($locale) === null) {
            return collect();
        }

        $suffix = $locale === 'bn' ? '_bn' : '';

        return self::query()->where('is_published', true)
            ->where(function (Builder $q) use ($suffix) {
                foreach (self::NEEDED as $column) {
                    $q->whereNotNull($column.$suffix)->where($column.$suffix, '<>', '');
                }
            })
            ->orderBy('sort_order')->orderBy('id')->get();
    }

    /** This text in the page's language only. */
    public function text(string $column): ?string
    {
        $value = trim((string) $this->getAttribute($column.(app()->getLocale() === 'bn' ? '_bn' : '')));

        return $value !== '' ? $value : null;
    }

    /** A safe link: a page on this site (/impact/eon) or an https address. */
    public function href(): ?string
    {
        $url = trim((string) $this->link_url);

        return match (true) {
            (bool) preg_match('#^/(?![/\\\\])#', $url) => url($url),
            str_starts_with(strtolower($url), 'https://') => $url,
            default => null,
        };
    }

    public function isExternal(): bool
    {
        return $this->href() !== null && ! str_starts_with(trim((string) $this->link_url), '/');
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        if (str_starts_with($this->logo_path, 'images/')) {
            $file = public_path($this->logo_path);

            return asset($this->logo_path).(is_file($file) ? '?v='.filemtime($file) : '');
        }

        return Storage::disk('public')->url($this->logo_path);
    }
}
