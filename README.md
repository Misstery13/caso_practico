# Caso práctico: Backend de pedidos (Laravel 13 + PostgreSQL 17)

API REST multitenant (SaaS) para procesar pedidos en línea: autenticación por token, aislamiento por empresa (ORM + Row Level Security de PostgreSQL), control de inventario transaccional, máquina de estados, facturas PDF y notificaciones en cola. Incluye un frontend SPA que consume la API.

## Ejecutar

Requisito: Docker Desktop.

```powershell
docker compose up -d --build
docker compose exec app php artisan db:seed
```

El primer arranque instala las dependencias de Composer y crea `backend/.env` automáticamente (tarda unos minutos).

Frontend en `http://localhost:8000` y API en `http://localhost:8000/api`. Usuarios de prueba (contraseña `password`):
`ana@andina.test` (Tienda Andina, productos 1-3) y `luis@pacifico.test` (Comercial Pacífico, productos 4-5).

Pruebas: `docker compose exec app php artisan test`

## Informe y evidencias

- Informe: [docs/Informe_Caso_Practico_Backend_Pedidos.pdf](docs/Informe_Caso_Practico_Backend_Pedidos.pdf)
- Capturas de una ejecución real: [docs/capturas/](docs/capturas/)

## Endpoints

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/api/login` | `{email, password}` → `{token, usuario, empresa}` |
| GET | `/api/pedidos` | Lista paginada (solo del tenant) |
| POST | `/api/pedidos` | `{"items":[{"producto_id":1,"cantidad":2}]}` → 201 |
| GET | `/api/pedidos/{id}` | Detalle con ítems |
| PUT | `/api/pedidos/{id}/estado` | `{"estado":"pagado"}` avanza el flujo |
| GET | `/api/pedidos/{id}/factura` | Factura PDF (se genera en segundo plano al pagar) |
| GET | `/api/productos` | Catálogo del tenant |

Las rutas de pedidos y productos exigen el header `Authorization: Bearer <token>` y `Accept: application/json`.

## Dónde está cada requisito

| Requisito del caso | Implementación |
|---|---|
| Arquitectura desacoplada: frontend SPA, solo JSON | `resources/views/app.blade.php`, servida en `/` |
| Modelo Tenant → Usuario/Pedido → Item, FKs, integridad en PostgreSQL | `database/migrations/` (FKs + `CHECK` de stock, cantidad y estado) |
| Migraciones versionadas (Init → Add_Table → Create_Index) | `0001_…users`, `2026_12_09_000001_…`, `2026_12_09_000002_…index`, `2026_12_09_000003_…row_level_security` |
| ORM Eloquent | `app/Models/` |
| Resource Controllers | `Route::apiResource('pedidos', …)` en `routes/api.php` |
| Capa 1: autenticación stateless con token | Laravel Sanctum, `auth:sanctum` → 401 |
| Capa 2: aislamiento multitenant | `app/Http/Middleware/IdentificarTenant.php` (403) + scope global `app/Models/Concerns/BelongsToTenant.php` (un pedido ajeno → 404) |
| PostgreSQL filtra a nivel de fila | Migración v1.3: políticas RLS `aislamiento_tenant`; el middleware hace `SET ROLE app_tenant` y fija `app.tenant_id` |
| Inyección de dependencias / Service Container | `PedidoService` inyectado en `PedidoController` |
| Transacción ACID + concurrencia | `PedidoService`: `DB::transaction` + `SELECT … FOR UPDATE` sobre el inventario |
| Máquina de estados | `app/Enums/EstadoPedido.php`; cancelar devuelve el stock; repetir el mismo estado es idempotente |
| Jobs y colas: correos y facturas PDF | `app/Jobs/GenerarFactura.php` (Dompdf) encadenado con `app/Jobs/NotificarPedido.php`; servicio `queue` en `docker-compose.yml` (correo en `storage/logs/laravel.log`, mailer `log`) |
| Prueba del flujo | `tests/Feature/PedidoFlowTest.php` |

## Simplificaciones

- El pago es simulado: el paso a `pagado` representa la confirmación de la pasarela.
- Las pruebas automatizadas usan SQLite en memoria, donde no existe RLS; la RLS se verifica sobre PostgreSQL (captura 16 del informe).
