<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        $autorizado = $usuario && (
            in_array($usuario->perfil, $roles, true)
            || (in_array('ti', $roles, true) && $usuario->isEquipeTi())
        );

        if (!$autorizado) {
            return response()->json([
                'mensagem' => 'Você não tem permissão para acessar este recurso.'
            ], 403);
        }

        return $next($request);
    }
}