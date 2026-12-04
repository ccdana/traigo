<?php

use App\Exceptions\ApiErrors;
use App\Http\Middleware\EnsureActiveStaff;
use App\Http\Middleware\EnsureCustomer;
use App\Http\Middleware\EnsureIdempotency;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTeamMember;
use App\Http\Middleware\EnsureWebStaff;
use App\Http\Middleware\ResolveRecordIds;
use App\Http\Middleware\SetDatabaseActor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [ResolveRecordIds::class]);
        $middleware->api(append: [ResolveRecordIds::class]);
        $middleware->alias([
            'staff' => EnsureActiveStaff::class,
            'role' => EnsureRole::class,
            'member' => EnsureTeamMember::class,
            'actor' => SetDatabaseActor::class,
            'idempotent' => EnsureIdempotency::class,
            'staff.web' => EnsureWebStaff::class,
            'customer.account' => EnsureCustomer::class,
        ]);

        // La API responde 401. En la web, el panel lleva a su ingreso y lo
        // demás (comprar y ver pedidos) al de clientes.
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->is('api/*') => null,
            $request->is('equipo', 'equipo/*') => route('staff.login'),
            default => route('store.login'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        ApiErrors::register($exceptions);
    })->create();
