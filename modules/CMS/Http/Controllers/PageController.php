<?php

namespace Modules\CMS\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\CMS\Models\CoreValue;
use Modules\CMS\Models\TeamMember;
use Modules\Publishing\Models\FounderIdea;

class PageController extends Controller
{
    public function home(): View
    {
        return view('cms::home', \Modules\CMS\Support\HomeData::get());
    }

    /** /our-team and /bn/our-team: the published team from Admin → Team. */
    public function team(): View
    {
        return view('cms::team', [
            'team' => TeamMember::query()->published()->ordered()->where('group', 'team')->get(),
            'founderIdeas' => FounderIdea::shownIn(app()->getLocale())->isNotEmpty(),
        ]);
    }

    public function about(): View
    {
        $people = TeamMember::query()->published()->ordered()->get()->groupBy('group');

        return view('cms::about', [
            'values' => CoreValue::query()->published()->ordered()->get(),
            'team' => $people->get('team', collect()),
            'advisors' => $people->get('advisor', collect()),
        ]);
    }

}
