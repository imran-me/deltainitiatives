<?php

namespace Modules\Core\Support;

/*
 * WP8 final QA (spec §9), read-only static pass, 29 Nov 2026. Browser checks NOT run.
 * [ ] AA contrast / 360-1440 no-scroll / 44px targets / EN-BN screenshots / LCP: needs browser pass.
 * [ ] Hex outside app.css + mail: still in Admin form/settings, CMS partials/person + eon-hero-diagram,
 *     Core delta-lines/avatar/public layout (theme-color), Programmes event.blade.php.
 * [x] Old palette removed from IdeaPortal mail, CMS partials/person, Core delta-lines and avatar.
 * [x] "Sample"/demo removed from Publishing people index/show. [ ] feed/bn still to check.
 * [x] Mail layouts outside IdeaPortal on §3 hex. [x] Admin shell navy. [x] hreflang en/bn in public layout.
 * [x] Sitemap drops 301 routes; new URLs added. [x] /bn mirrors show "coming soon" + EN link.
 */

use Closure;
use Throwable;

/**
 * Modules contribute URLs to /sitemap.xml from their service providers:
 *   app(Sitemap::class)->add(fn () => [['loc' => route('about'), 'priority' => 0.8]]);
 */
class Sitemap
{
    /** @var array<int, Closure> */
    protected array $sources = [];

    public function add(Closure $source): void
    {
        $this->sources[] = $source;
    }

    /** @return array<int, array{loc: string, lastmod?: string|null, changefreq?: string, priority?: float}> */
    public function entries(): array
    {
        $entries = [];

        foreach ($this->sources as $source) {
            try {
                foreach ($source() as $entry) {
                    if (! $this->isRedirect($entry['loc'])) {
                        $entries[$entry['loc']] = $entry;
                    }
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return array_values($entries);
    }

    /** Deleted pages survive only as 301 routes; keep them out of the sitemap. */
    protected function isRedirect(string $loc): bool
    {
        try {
            $route = app('router')->getRoutes()->match(\Illuminate\Http\Request::create($loc, 'GET'));
        } catch (Throwable) {
            return true;
        }

        return str_contains((string) $route->getActionName(), 'RedirectController');
    }
}
