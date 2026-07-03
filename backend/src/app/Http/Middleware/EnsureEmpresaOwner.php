<?php

namespace App\Http\Middleware;

use App\Models\Empresa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garante que a {empresa} da rota pertence ao usuário autenticado.
 * Base do isolamento multi-tenant: ninguém acessa CNPJ/notas de outra conta.
 */
class EnsureEmpresaOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $empresa = $request->route('empresa');

        if ($empresa instanceof Empresa && $empresa->user_id !== $request->user()?->id) {
            abort(Response::HTTP_FORBIDDEN, 'Esta empresa não pertence à sua conta.');
        }

        return $next($request);
    }
}
