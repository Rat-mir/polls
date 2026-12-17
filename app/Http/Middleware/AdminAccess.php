<?php

namespace App\Http\Middleware;

use App\Models\Poll;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminAccess
{
    public function handle(Request $request, Closure $next)
    {
        Gate::authorize($request->isMethodSafe() || $request->is('admin/logout') ? 'viewAny' : 'manage', Poll::class);

        return $next($request);
    }
}
