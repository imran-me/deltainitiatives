<?php

namespace Modules\CMS\Support;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Modules\CMS\Models\TextOverride;
use Throwable;

/** Visits every static public page once so all its text shows up in Admin -> Page text. */
class TextScanner
{
    /** @return array<int, string> */
    public function paths(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods(), true))
            ->map(fn ($r) => '/'.ltrim($r->uri(), '/'))
            ->reject(fn ($u) => str_contains($u, '{') || str_starts_with($u, '/admin') || str_contains($u, '.') || in_array($u, ['/up', '/feed', '/sitemap'], true)
                || preg_match('#^/(storage|api|build|login|logout|password|verify|up)#', $u))
            ->unique()->sort()->values()->all();
    }

    /** @return array{pages: int, texts: int} */
    public function scan(): array
    {
        Cache::put('delta.text.epoch', (int) Cache::get('delta.text.epoch', 0) + 1, now()->addYear());

        $before = TextOverride::query()->count();
        $kernel = app(Kernel::class);
        $original = app('request');
        $pages = 0;

        foreach ($this->paths() as $path) {
            try {
                $kernel->handle(Request::create($path, 'GET'));
                $pages++;
            } catch (Throwable) {
                // a page that errors is skipped; the others still get scanned
            }
        }

        app()->instance('request', $original);
        Facade::clearResolvedInstance('request');

        return ['pages' => $pages, 'texts' => TextOverride::query()->count() - $before];
    }
}
