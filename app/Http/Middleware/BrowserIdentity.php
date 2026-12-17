<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class BrowserIdentity
{
    public function handle(Request $request, Closure $next)
    {
        $browser = $request->cookie('poll_browser');
        if (! is_string($browser) || ! preg_match('/^[a-f0-9]{64}$/D', $browser)) {
            $browser = bin2hex(random_bytes(32));
            Cookie::queue(cookie('poll_browser', $browser, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'));
        }
        $request->attributes->set('browser_hash', hash('sha256', $browser));

        return $next($request);
    }
}
