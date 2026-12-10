<?php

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
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['tenant' => \App\Http\Middleware\IdentificarTenant::class]);

        // El tenant debe fijarse ANTES de resolver {pedido} en la ruta;
        // si no, el route model binding buscaría el pedido sin filtrar por tenant.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\IdentificarTenant::class,
        );

        // Es una API sin página de login: a un invitado se le responde 401 en JSON, no se le redirige.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );

        $exceptions->render(fn (\Illuminate\Auth\AuthenticationException $e) => response()->json(
            ['message' => 'No autenticado. Envía el token en el header Authorization: Bearer <token>.'], 401));

        // 404 genérico: no revela nombres internos de modelos.
        $exceptions->render(fn (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, Request $request) => $request->is('api', 'api/*')
            ? response()->json(['message' => 'Recurso no encontrado.'], 404)
            : null);
    })->create();
