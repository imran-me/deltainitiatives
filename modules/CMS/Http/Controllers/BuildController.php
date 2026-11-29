<?php

namespace Modules\CMS\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Modules\CMS\Models\Partner;
use Modules\CMS\Models\Service;
use Modules\IdeaPortal\Models\Outcome;
use Modules\Publishing\Http\Requests\HireRequest;
use Modules\Publishing\Models\CaseStudy;
use Modules\Publishing\Models\ServiceRequest;
use Throwable;

/**
 * WP6: Delta Build services, /hire, /impact board and /partners.
 * Everything renders from the database; sections with no real rows hide.
 */
class BuildController extends Controller
{
    /** Old service slugs → new ones (also in routes/web.php redirects; kept here so the {slug} route never 404s them). */
    public const LEGACY_SLUGS = [
        'custom-software' => 'software-development',
        'business-systems' => 'custom-systems-erp',
        'brand' => 'brand-to-market',
        'prototypes' => 'idea-to-venture',
        'tech-support' => null,
        'expert-network' => null,
    ];

    /** Pipeline board columns on /impact (CaseStudy.stage / Outcome.type). */
    public const BOARD = [
        'pitched' => ['Pitched', ['pitched_to']],
        'in_talks' => ['In talks', ['in_talks']],
        'piloting' => ['Piloting', ['pilot']],
        'implemented' => ['Implemented', ['implemented']],
    ];

    public function services(): View
    {
        return view('cms::services.index', [
            'services' => $this->safe(fn () => Service::query()->visible()->get()),
            'eon' => $this->eonCase(),
            'marketplaces' => $this->marketplaces(),
        ]);
    }

    public function service(string $slug): View|RedirectResponse
    {
        if (array_key_exists($slug, self::LEGACY_SLUGS)) {
            $to = self::LEGACY_SLUGS[$slug];

            return redirect()->to($to ? route('services.show', $to) : route('services.index'), 301);
        }

        $service = $this->safe(fn () => Service::query()->where('is_published', true)->where('slug', $slug)->first(), null);
        abort_if($service === null, 404);

        return view('cms::services.show', [
            'service' => $service,
            'others' => $this->safe(fn () => Service::query()->visible()->where('id', '!=', $service->id)->get()),
            'eon' => in_array($slug, ['software-development', 'custom-systems-erp'], true) ? $this->eonCase() : null,
        ]);
    }

    public function hire(Request $request): View
    {
        $services = $this->safe(fn () => Service::query()->visible()->get());
        $talentSlug = (string) $request->query('talent', '');
        $talent = null;

        // Talent model belongs to WP5; read it only if the module exists.
        if ($talentSlug !== '' && class_exists(\Modules\Talent\Models\Talent::class)) {
            $talent = $this->safe(fn () => \Modules\Talent\Models\Talent::query()->where('slug', $talentSlug)->first(), null);
        }

        return view('publishing::service-request.hire', [
            'serviceOptions' => $services->mapWithKeys(fn (Service $s) => [$s->slug => $s->title()])->all(),
            'preselect' => $services->contains('slug', $request->query('service')) ? $request->query('service') : null,
            'talent' => $talent,
            'marketplaces' => $this->marketplaces(),
        ]);
    }

    public function storeHire(HireRequest $request): RedirectResponse
    {
        $data = $request->payload();
        $service = filled($data['service'] ?? null) ? Service::query()->where('slug', $data['service'])->first() : null;
        $talentId = null;

        if (filled($data['talent'] ?? null) && class_exists(\Modules\Talent\Models\Talent::class)) {
            $talentId = $this->safe(fn () => \Modules\Talent\Models\Talent::query()->where('slug', $data['talent'])->value('id'), null);
        }

        ServiceRequest::query()->create([
            'service' => $service?->slug ?? 'not-sure',
            'service_id' => $service?->id,
            'engagement_type' => $data['engagement_type'],
            'budget_band' => $data['budget_band'] ?? 'on_request',
            'timeline' => $data['timeline'] ?? null,
            'talent_id' => $talentId,
            'source' => 'site',
            'name' => trim($data['name']),
            'organization' => filled($data['organization'] ?? null) ? trim($data['organization']) : null,
            'email' => mb_strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            'message' => trim($data['message']),
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        return redirect()->to(route('hire').'#hire-form')
            ->with('success', 'Thank you. We have your request and will reply with a team and a fixed quote within three working days.');
    }

    public function impact(): View
    {
        $cases = $this->safe(fn () => CaseStudy::query()->visible()->get());
        // EON first, always.
        $cases = $cases->sortBy(fn (CaseStudy $c) => $c->slug === 'eon' ? 0 : 1)->values();
        $outcomes = $this->safe(fn () => Outcome::query()->public()->with('submission')->orderByDesc('date')->get());

        $board = collect(self::BOARD)->map(fn ($col, $stage) => [
            'label' => $col[0],
            'cases' => $cases->where('stage', $stage)->values(),
            'outcomes' => $outcomes->whereIn('type', $col[1])->values(),
        ]);

        return view('cms::impact.index', [
            'cases' => $cases,
            'board' => $board,
            'hasRows' => $cases->isNotEmpty() || $outcomes->isNotEmpty(),
        ]);
    }

    public function impactShow(string $slug): View
    {
        $case = $this->safe(fn () => CaseStudy::query()->where('is_published', true)->where('slug', $slug)->first(), null);
        abort_if($case === null, 404);

        return view($slug === 'eon' ? 'cms::eon' : 'cms::impact.show', ['case' => $case]);
    }

    public function partners(Request $request): View
    {
        $types = $this->safe(fn () => \Modules\Partnerships\Models\PartnershipType::query()->published()->ordered()->get());
        $audience = (string) $request->query('audience', '');

        return view('partnerships::index', [
            'logos' => $this->safe(fn () => Partner::query()->signed()->ordered()->get()),
            'audiences' => \Modules\Partnerships\Http\Requests\PartnerInquiryRequest::AUDIENCES,
            'preselect' => array_key_exists($audience, \Modules\Partnerships\Http\Requests\PartnerInquiryRequest::AUDIENCES) ? $audience : null,
            'typeOptions' => $types->pluck('name', 'slug')->all(),
        ]);
    }

    protected function eonCase(): ?CaseStudy
    {
        return $this->safe(fn () => CaseStudy::query()->where('is_published', true)->where('slug', 'eon')->first(), null);
    }

    /** @return array<string, string> label => url, only those configured */
    protected function marketplaces(): array
    {
        return array_filter([
            'Fiverr' => config('core.marketplaces.fiverr'),
            'Upwork' => config('core.marketplaces.upwork'),
        ]);
    }

    /** Runs a query; a missing table (migrations not yet run) yields an empty result instead of a 500. */
    protected function safe(callable $query, mixed $fallback = 'collection'): mixed
    {
        try {
            return $query();
        } catch (Throwable $e) {
            report($e);

            return $fallback === 'collection' ? new Collection : $fallback;
        }
    }
}
