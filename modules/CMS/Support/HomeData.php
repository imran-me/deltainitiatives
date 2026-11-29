<?php

namespace Modules\CMS\Support;

use Illuminate\Support\Collection;

/**
 * Data for the home page (spec §1), shared by the EN (/) and BN (/bn) controllers.
 * Every query fails soft to an empty collection / null so a missing table or module hides its section
 * instead of breaking the page. No counters, no manual numbers.
 */
class HomeData
{
    public static function get(): array
    {
        $ideas = self::safe(fn () => \Modules\Publishing\Models\PublicIdea::query()->visible()
            ->where('is_demo', false)
            ->whereNotNull('idea_submission_id')
            ->whereHas('submission', fn ($q) => $q->where('consent_to_publish', true))
            ->with('submission.authors')
            ->orderByDesc('is_featured')->orderByDesc('published_at')->limit(3)->get());

        return [
            'ideas' => $ideas,
            'hackathon' => self::safe(fn () => \Modules\Programmes\Models\Programme::query()->hackathons()
                ->whereIn('status', ['open', 'announced'])->with('problemOwner')
                ->orderByRaw("case when status = 'open' then 0 else 1 end")->orderByDesc('id')->first(), null),
            'services' => self::safe(fn () => \Modules\CMS\Models\Service::query()->visible()->limit(6)->get()),
            'talents' => self::talents(),
            'caseStudy' => self::safe(fn () => \Modules\Publishing\Models\CaseStudy::query()->visible()->first(), null),
            'outcomes' => self::safe(fn () => \Modules\IdeaPortal\Models\Outcome::query()->public()->orderByDesc('date')->limit(12)->get()),
            // OWNER: set DELTA_FIVERR_URL / DELTA_UPWORK_URL (config core.marketplaces.*) to show the "as a company" line.
            'marketplaces' => array_filter([
                'Fiverr' => config('core.marketplaces.fiverr'),
                'Upwork' => config('core.marketplaces.upwork'),
            ]),
            // OWNER: path (under public/) of a consented team photo for the Δ window, e.g. images/team/summit.webp.
            'teamPhoto' => config('core.home.team_photo'),
        ];
    }

    /** Verified, consented, public talents (Talent module is WP5; absent module = empty). */
    private static function talents(): Collection
    {
        $class = 'Modules\\Talent\\Models\\Talent';
        if (! class_exists($class)) {
            return collect();
        }

        return self::safe(fn () => $class::query()->where('is_public', true)
            ->whereNotNull('verified_at')->whereNotNull('photo_consent_at')
            ->latest('verified_at')->limit(8)->get());
    }

    private static function safe(callable $query, mixed $fallback = 'collection'): mixed
    {
        try {
            return $query();
        } catch (\Throwable) {
            return $fallback === 'collection' ? collect() : $fallback;
        }
    }
}
