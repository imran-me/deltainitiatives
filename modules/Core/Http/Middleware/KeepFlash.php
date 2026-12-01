<?php

namespace Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel keeps "Saved." messages, form errors and typed text for one more request only.
 * Chat and feed pages check for news in the background, so a check could use them up before
 * the person's own page loaded. Background checks now leave them for that page.
 */
class KeepFlash
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->expectsJson() && $request->hasSession()) {
            $request->session()->reflash();
        }

        return $next($request);
    }
}
