<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\RateLimiter;

class SubmissionLimit
{
    public function handle($request, Closure $next)
    {
        $key = 'submit:'.$request->ip();
        abort_if(RateLimiter::tooManyAttempts($key, 10), 429, 'Слишком много отправок. Повторите через минуту.');
        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
