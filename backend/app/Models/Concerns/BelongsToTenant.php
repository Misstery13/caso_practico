<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Inyección de contexto global en el ORM: toda consulta del modelo se filtra
 * por el tenant activo (WHERE tenant_id = ?) y todo registro nuevo lo hereda.
 * El tenant activo lo fija el middleware IdentificarTenant a partir del token.
 */
trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query) {
            if (app()->bound('tenant.id')) {
                $query->where($query->qualifyColumn('tenant_id'), app('tenant.id'));
            }
        });

        static::creating(function ($model) {
            if (app()->bound('tenant.id')) {
                $model->tenant_id = app('tenant.id');
            }
        });
    }
}
