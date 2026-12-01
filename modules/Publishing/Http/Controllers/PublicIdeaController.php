<?php

namespace Modules\Publishing\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\IdeaPortal\Models\IdeaSubmission;
use Modules\Publishing\Models\FounderIdea;
use Modules\Publishing\Models\PublicIdea;

/**
 * Public ideas showcase (spec §5): /ideas, /ideas/how-we-judge, /ideas/{slug}.
 * An idea shows only when it is published AND its submission has consent_to_publish
 * at a public stage. Votes stay in the database and are never rendered.
 */
class PublicIdeaController extends Controller
{
    /** Published + consented + public stage. */
    protected function visible(): Builder
    {
        return PublicIdea::query()->withPage()
            ->with(['submission.authors']);
    }

    public function index(Request $request): View
    {
        $sectors = (array) config('core.taxonomy.sectors', []);
        $sdgs = (array) config('core.taxonomy.sdgs', []);

        $sector = (string) $request->query('sector', '');
        $sector = array_key_exists($sector, $sectors) ? $sector : '';
        $stage = (string) $request->query('stage', '');
        $stage = in_array($stage, IdeaSubmission::PUBLIC_STAGES, true) ? $stage : '';
        $sdg = (int) $request->query('sdg', 0);
        $sdg = array_key_exists($sdg, $sdgs) ? $sdg : 0;

        $total = $this->visible()->count();

        $ideas = $this->visible()
            ->when($sector !== '', fn ($q) => $q->whereHas('submission', fn ($s) => $s->where('sector', $sector)))
            ->when($stage !== '', fn ($q) => $q->whereHas('submission', fn ($s) => $s->where('stage', $stage)))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->get()
            // SDG tags are JSON; filter in PHP so it works on every database driver.
            ->when($sdg > 0, fn ($c) => $c->filter(fn (PublicIdea $i) => in_array($sdg, array_map('intval', (array) ($i->submission->sdg_tags ?? [])), true)))
            ->values();

        return view('publishing::ideas.index', [
            'ideas' => $ideas,
            'total' => $total,
            // The founder's own ideas: not judged, not filtered, no receipts. Shown in their own section.
            'founderIdeas' => FounderIdea::shownIn(app()->getLocale()),
            'founderWords' => FounderIdea::wording(app()->getLocale()),
            'filters' => ['sector' => $sector, 'stage' => $stage, 'sdg' => $sdg],
            'sectors' => $sectors,
            'sdgs' => $sdgs,
            'stages' => IdeaSubmission::PUBLIC_STAGES,
        ]);
    }

    public function show(string $idea): View
    {
        $idea = $this->visible()->where('slug', $idea)->with('submission.outcomes')->firstOrFail();

        return view('publishing::ideas.show', ['idea' => $idea, 'sub' => $idea->submission]);
    }

    public function howWeJudge(): View
    {
        return view('publishing::ideas.how-we-judge');
    }
}
