<?php

namespace Modules\CMS\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\CMS\Models\TextOverride;
use Modules\CMS\Support\TextScanner;

/** Admin -> Page text: edit any wording, SEO title/description or image printed on the public pages. */
class PageTextController extends Controller
{
    public function index(Request $request): View
    {
        $rows = TextOverride::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], (string) $request->input('q')).'%';
                $q->where(fn ($w) => $w->where('original', 'like', $term)->orWhere('replacement', 'like', $term));
            })
            ->when($request->filled('kind'), fn ($q) => $q->where('kind', $request->input('kind')))
            ->when($request->filled('page'), fn ($q) => $q->where('page', $request->input('page')))
            ->when(in_array($request->input('locale'), ['en', 'bn'], true), fn ($q) => $q->where('locale', $request->input('locale')))
            ->when($request->input('status') === 'edited', fn ($q) => $q->whereNotNull('replacement')->where('replacement', '!=', ''))
            ->orderBy('page')->orderBy('id')
            ->paginate(30)->withQueryString();

        return view('cms::admin.page-text', [
            'rows' => $rows,
            'pages' => TextOverride::query()->whereNotNull('page')->distinct()->orderBy('page')->pluck('page'),
            'total' => TextOverride::query()->count(),
            'edited' => TextOverride::query()->whereNotNull('replacement')->where('replacement', '!=', '')->count(),
        ]);
    }

    public function update(Request $request, TextOverride $override): RedirectResponse
    {
        $request->validate([
            'replacement' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $value = trim((string) $request->input('replacement'));

        if ($request->hasFile('image') && $override->isImage()) {
            $value = Storage::disk('public')->url($request->file('image')->store('site', 'public'));
        }

        $override->update(['replacement' => $value === '' || $value === $override->original ? null : $value]);
        audit('pagetext.updated', $override, 'Edited page text ('.$override->kind.')', ['page' => $override->page]);

        return back()->with('success', $override->replacement ? 'Saved. The public page now shows your text.' : 'Reset to the original text.');
    }

    public function reset(TextOverride $override): RedirectResponse
    {
        $override->update(['replacement' => null]);
        audit('pagetext.reset', $override, 'Reset page text to original', ['page' => $override->page]);

        return back()->with('success', 'Reset to the original text.');
    }

    public function scan(TextScanner $scanner): RedirectResponse
    {
        $result = $scanner->scan();
        audit('pagetext.scanned', null, "Scanned {$result['pages']} pages", $result);

        return back()->with('success', "Scanned {$result['pages']} pages, found {$result['texts']} new texts.");
    }
}
