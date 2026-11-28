<?php

namespace Modules\CMS\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\CMS\Support\TextOverrides;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Applies editor-saved text overrides to public HTML and records new strings for the admin. */
class ApplyTextOverrides
{
    public function __construct(protected TextOverrides $texts) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('cms.text_overrides', true) || ! $this->eligible($request, $response)) {
            return $response;
        }

        try {
            $page = '/'.ltrim($request->path(), '/');
            $locale = str_starts_with($request->path(), 'bn') ? 'bn' : 'en';
            $static = $request->route() && $request->route()->parameterNames() === [] && $request->query() === [];

            $epoch = Cache::get('delta.text.epoch', 0);
            $seenKey = 'delta.text.seen.'.$epoch.'.'.md5($page);
            $record = $static && ! Cache::has($seenKey);
            $hasMap = $this->texts->map() !== [];

            if (! $record && ! $hasMap) {
                return $response;
            }

            $html = (string) $response->getContent();

            if ($record) {
                [$html] = $this->texts->applyAndRecord($html, $page, $locale);
                Cache::put($seenKey, 1, now()->addDay());
            } else {
                $html = $this->texts->apply($html);
            }

            $response->setContent($html);
        } catch (Throwable $e) {
            report($e); // editing helpers must never take the public site down
        }

        return $response;
    }

    protected function eligible(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200 || $request->is('admin', 'admin/*')) {
            return false;
        }

        return str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && Schema::hasTable('text_overrides');
    }
}
