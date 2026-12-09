<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Capa 2 de seguridad: corre después de auth:sanctum (capa 1, que ya respondió
 * 401 si el token no es válido) y fija el tenant del usuario como contexto
 * global para el ORM. Sin tenant => 403.
 */
class IdentificarTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = $request->user()?->tenant_id;

        abort_unless($tenantId, 403, 'Usuario sin tenant asignado.');

        app()->instance('tenant.id', $tenantId);

        return $next($request);
    }
}
