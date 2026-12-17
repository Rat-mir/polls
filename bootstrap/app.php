<?php

use App\Http\Middleware\AdminAccess;
use App\Http\Middleware\TokenAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/admin/login');
        $middleware->alias(['admin.access' => AdminAccess::class, 'api.token' => TokenAccess::class]);
        $middleware->prependToPriorityList(SubstituteBindings::class, TokenAccess::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, AdminAccess::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
