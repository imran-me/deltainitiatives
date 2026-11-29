<?php

namespace Modules\CMS\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\CMS\Models\CoreValue;
use Modules\CMS\Models\TeamMember;

class PageController extends Controller
{
    public function home(): View
    {
        return view('cms::home', \Modules\CMS\Support\HomeData::get());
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
