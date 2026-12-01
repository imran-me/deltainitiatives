<?php

namespace Modules\Publishing\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The Bangla feed adds ?lang=bn to its requests, so new comments and posts come back in Bangla labels. */
class FeedLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->query('lang') === 'bn') {
            app()->setLocale('bn');
            \Carbon\Carbon::setLocale('bn');
        }

        return $next($request);
    }
}
