<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        // Row Level Security: desde aquí PostgreSQL solo devuelve filas de este tenant.
        // ponytail: asume una conexión por petición (php artisan serve / FPM); con Octane habría que hacer RESET ROLE al terminar.
        if (DB::getDriverName() === 'pgsql') {
            DB::select("SELECT set_config('app.tenant_id', ?, false)", [(string) $tenantId]);
            DB::statement('SET ROLE app_tenant');
        }

        return $next($request);
    }
}
