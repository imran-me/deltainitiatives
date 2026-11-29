<?php

namespace Modules\CMS\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\CMS\Support\BanglaServices;
use Modules\Publishing\Models\Article;
use Modules\Publishing\Models\Person;
use Modules\Publishing\Models\WorkedWith;

/** Bangla (/bn) versions of the main pages. Database content falls back to English where no Bangla exists. */
class BanglaController extends Controller
{
    public function home(): View
    {
        return view('cms::bn.home', \Modules\CMS\Support\HomeData::get());
    }

    public function service(string $slug): View
    {
        $data = BanglaServices::find($slug);
        abort_if($data === null, 404);

        return view('cms::bn.service', ['slug' => $slug, 's' => $data]);
    }

    public function about(): View
    {
        // Same page and data as /about; the view switches to Bangla strings from the locale (set by the /bn group).
        return app(PageController::class)->about();
    }

    public function insights(): View
    {
        return view('cms::bn.insights', ['articles' => Article::query()->visible()->orderByDesc('published_at')->get()]);
    }

    public function people(): View
    {
        return view('cms::bn.people', ['people' => Person::query()->published()->ordered()->get()]);
    }

    public function partners(): View
    {
        return view('cms::bn.partners', ['worked' => WorkedWith::query()->published()->ordered()->get()]);
    }
}
