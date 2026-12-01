<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(function (Request $request) {
            return ($request->is('api/*') || $request->expectsJson()) ? null : '/';
        });

        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'active.user' => \App\Http\Middleware\EnsureActiveUser::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (Request $request): bool {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'erro' => 'Não autenticado. Faça login novamente.',
                    'mensagem' => 'Não autenticado. Faça login novamente.',
                ], 401);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $msg = $e->getMessage() ?: 'Você não tem permissão para realizar esta ação.';
                return response()->json([
                    'erro' => $msg,
                    'mensagem' => $msg,
                ], 403);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $msg = $e->getPrevious() instanceof ModelNotFoundException
                    ? 'Registro não encontrado.'
                    : 'Rota da API não encontrada.';
                return response()->json([
                    'erro' => $msg,
                    'mensagem' => $msg,
                ], 404);
            }
        });
    })->create();
