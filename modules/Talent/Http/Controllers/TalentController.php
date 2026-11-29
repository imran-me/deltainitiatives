<?php

namespace Modules\Talent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\IdeaPortal\Models\IdeaSubmission;
use Modules\Talent\Models\Talent;

/**
 * Public talent pages, /talent and /talent/{slug} (EN + /bn).
 * Only verified talents with photo consent are ever shown.
 */
class TalentController extends Controller
{
    public function index(Request $request): View
    {
        $all = Talent::query()->publiclyVisible()->orderBy('name_en')->get();
        $showGrid = $all->count() >= Talent::MIN_PUBLIC;

        $disciplines = $all->pluck('discipline')->filter()->unique()->sort()->values();
        $skills = $all->pluck('skills')->flatten()->filter()->countBy()->sortDesc()->keys()->take(12)->values();

        $discipline = (string) $request->query('discipline', '');
        $skill = (string) $request->query('skill', '');

        $talents = $all
            ->when($discipline !== '' && $disciplines->contains($discipline), fn ($c) => $c->where('discipline', $discipline))
            ->when($skill !== '' && $skills->contains($skill), fn ($c) => $c->filter(fn (Talent $t) => in_array($skill, $t->skills ?? [], true)))
            ->values();

        return view('talent::index', compact('talents', 'showGrid', 'disciplines', 'skills', 'discipline', 'skill'));
    }

    public function show(string $slug): View
    {
        $talent = Talent::query()->publiclyVisible()->where('slug', $slug)->firstOrFail();

        $ideas = IdeaSubmission::query()
            ->publiclyVisible()
            ->whereHas('authors', fn ($q) => $q->where('talent_id', $talent->getKey()))
            ->latest('submitted_at')
            ->get(['id', 'title', 'public_code', 'stage']);

        $delivered = $talent->engagements()->where('status', 'delivered')->latest('end_date')->get(['engagements.id', 'title', 'end_date']);

        return view('talent::show', compact('talent', 'ideas', 'delivered'));
    }
}
