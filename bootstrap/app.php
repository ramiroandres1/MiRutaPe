<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['rol' => \App\Http\Middleware\VerificarRol::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        // En el hosting el HTTPS termina en el balanceador: confiar en sus cabeceras para generar enlaces https.
        $middleware->trustProxies(at: '*');
        // La entrada rápida de la demo y el cierre de sesión no fallan si la página quedó abierta mucho tiempo.
        $middleware->validateCsrfTokens(except: ['demo/*', 'logout']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Token CSRF vencido (página abierta mucho tiempo o servidor reiniciado): volver en vez de mostrar el error 419.
        // Laravel ya la convirtió en un HttpException 419 cuando llega aquí.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'La sesión expiró. Recarga la página.'], 419);
            }

            return (auth()->check() ? redirect()->back() : redirect()->route('login'))
                ->withErrors(['sesion' => 'La página había caducado. Inténtalo de nuevo.']);
        });
    })->create();
