<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * v1.3 (Row_Level_Security): segunda barrera de aislamiento, ahora en PostgreSQL.
 * Aunque el código olvidara el filtro por tenant (global scope), la base de datos
 * solo devuelve filas cuyo tenant_id coincide con app.tenant_id de la sesión.
 *
 * El middleware IdentificarTenant hace SET ROLE app_tenant (rol sin privilegios de
 * dueño, al que sí se le aplica RLS) y fija app.tenant_id. Migraciones, seeders y
 * el worker de colas siguen con el usuario dueño, que no está sujeto a RLS.
 */
return new class extends Migration
{
    private const TABLAS = ['productos', 'pedidos'];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $tenantActual = "NULLIF(current_setting('app.tenant_id', true), '')::bigint";

        DB::unprepared(<<<'SQL'
            DO $$ BEGIN
                IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'app_tenant') THEN
                    CREATE ROLE app_tenant NOLOGIN;
                END IF;
            END $$;
            GRANT app_tenant TO CURRENT_USER;
            GRANT USAGE ON SCHEMA public TO app_tenant;
            GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO app_tenant;
            GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO app_tenant;
            ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO app_tenant;
            ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO app_tenant;
        SQL);

        foreach (self::TABLAS as $tabla) {
            DB::statement("ALTER TABLE {$tabla} ENABLE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY aislamiento_tenant ON {$tabla}
                USING (tenant_id = {$tenantActual}) WITH CHECK (tenant_id = {$tenantActual})");
        }

        // Los ítems no tienen tenant_id: son visibles solo si su pedido lo es (pedidos ya está filtrado por RLS).
        DB::statement('ALTER TABLE pedido_items ENABLE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY aislamiento_tenant ON pedido_items
            USING (EXISTS (SELECT 1 FROM pedidos p WHERE p.id = pedido_id))
            WITH CHECK (EXISTS (SELECT 1 FROM pedidos p WHERE p.id = pedido_id))');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ([...self::TABLAS, 'pedido_items'] as $tabla) {
            DB::statement("DROP POLICY IF EXISTS aislamiento_tenant ON {$tabla}");
            DB::statement("ALTER TABLE {$tabla} DISABLE ROW LEVEL SECURITY");
        }

        DB::unprepared('ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON TABLES FROM app_tenant;
            ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE ALL ON SEQUENCES FROM app_tenant;
            DROP OWNED BY app_tenant; DROP ROLE app_tenant;');
    }
};
