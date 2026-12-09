# Caso práctico: Backend de pedidos (Laravel 13 + PostgreSQL 17)

API REST multitenant (SaaS) para procesar pedidos en línea: autenticación por token, aislamiento por empresa, control de inventario transaccional, máquina de estados y notificaciones en cola.

## Ejecutar

Requisito: Docker Desktop.

```powershell
docker compose up -d --build
docker compose exec app php artisan db:seed
```

El primer arranque instala las dependencias de Composer y crea `backend/.env` automáticamente (tarda unos minutos).

API en `http://localhost:8000/api`. Usuarios de prueba (contraseña `password`):
`ana@andina.test` (Tienda Andina, productos 1-3) y `luis@pacifico.test` (Comercial Pacífico, productos 4-5).

Pruebas: `docker compose exec app php artisan test`

## Informe y evidencias

- Informe: [docs/Informe_Caso_Practico_Backend_Pedidos.pdf](docs/Informe_Caso_Practico_Backend_Pedidos.pdf)
- Capturas de una ejecución real: [docs/capturas/](docs/capturas/)

## Endpoints

| Método | Ruta | Descripción |
|---|---|---|
| POST | `/api/login` | `{email, password}` → `{token}` |
| GET | `/api/pedidos` | Lista paginada (solo del tenant) |
| POST | `/api/pedidos` | `{"items":[{"producto_id":1,"cantidad":2}]}` → 201 |
| GET | `/api/pedidos/{id}` | Detalle con ítems |
| PUT | `/api/pedidos/{id}/estado` | `{"estado":"pagado"}` avanza el flujo |

Las rutas de pedidos exigen el header `Authorization: Bearer <token>` y `Accept: application/json`.

## Dónde está cada requisito

| Requisito del caso | Implementación |
|---|---|
| Modelo Tenant → Usuario/Pedido → Item, FKs, integridad en PostgreSQL | `database/migrations/` (FKs + `CHECK` de stock, cantidad y estado) |
| Migraciones versionadas (Init → Add_Table → Create_Index) | `0001_…users`, `2026_12_09_000001_…`, `2026_12_09_000002_…index` |
| ORM Eloquent | `app/Models/` |
| Capa 1: autenticación stateless con token | Laravel Sanctum, `auth:sanctum` → 401 |
| Capa 2: aislamiento multitenant | `app/Http/Middleware/IdentificarTenant.php` (403) + scope global `app/Models/Concerns/BelongsToTenant.php` (un pedido ajeno → 404) |
| Inyección de dependencias / Service Container | `PedidoService` inyectado en `PedidoController` |
| Transacción ACID + concurrencia | `PedidoService`: `DB::transaction` + `SELECT … FOR UPDATE` sobre el inventario |
| Máquina de estados | `app/Enums/EstadoPedido.php`; cancelar devuelve el stock; repetir el mismo estado es idempotente |
| Jobs y colas | `app/Jobs/NotificarPedido.php`, servicio `queue` en `docker-compose.yml` (correo en `storage/logs/laravel.log`, mailer `log`) |
| Prueba del flujo | `tests/Feature/PedidoFlowTest.php` |

## Simplificaciones

- El pago es simulado: el paso a `pagado` representa la confirmación de la pasarela.
- No se genera la factura en PDF (requeriría p. ej. `barryvdh/laravel-dompdf` en otro Job).
- El aislamiento se aplica en el ORM; la Row-Level Security nativa de PostgreSQL sería una segunda barrera opcional.
