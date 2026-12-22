# Caso práctico: Backend de pedidos (Laravel 13 + PostgreSQL 17)

API REST multitenant (SaaS) para procesar pedidos en línea: autenticación por token, aislamiento por empresa (ORM + Row Level Security de PostgreSQL), control de inventario transaccional, máquina de estados, facturas PDF y notificaciones en cola. Incluye un frontend SPA que consume la API.

## Despliegue en una máquina limpia

Requisito: Docker Desktop (o Docker Engine + Compose v2). No hace falta PHP, Composer ni PostgreSQL en el equipo.

```powershell
git clone https://github.com/Misstery13/caso_practico.git
cd caso_practico
copy .env.example .env        # Linux/macOS: cp .env.example .env
docker compose up -d --build
docker compose ps             # los 5 servicios deben quedar (healthy)
docker compose exec app php artisan db:seed --force   # datos de demostración
```

No hay que editar código ni el `.env`: la `APP_KEY` se genera sola en el primer arranque y las migraciones corren automáticamente.

Frontend en `http://localhost:8000` y API en `http://localhost:8000/api`. Usuarios de prueba (contraseña `password`):
`ana@andina.test` (Tienda Andina, productos 1-3) y `luis@pacifico.test` (Comercial Pacífico, productos 4-5).

## Arquitectura de red y puertos

```mermaid
flowchart LR
    host(["Host / navegador"]) -- "localhost:8000" --> web
    subgraph red_backend["red_backend (bridge privada)"]
        web["web<br/>Nginx sin root :8080"] -- "FastCGI app:9000" --> app["app<br/>Laravel PHP-FPM"]
        app -- "db:5432" --> db[("db<br/>PostgreSQL 17")]
        app -- "redis:6379" --> redis[("redis<br/>Redis 8")]
        queue["queue<br/>queue:work"] -- "db:5432" --> db
        queue -- "redis:6379" --> redis
    end
    db --- v1[("pg_data")]
    redis --- v2[("redis_data")]
    app & queue --- v3[("app_storage")]
```

| Servicio | Imagen | Puerto en el host | Usuario | Healthcheck |
|---|---|---|---|---|
| `web` | `Dockerfile` etapa `web` (nginx-unprivileged) | **8000 → 8080** (único) | `nginx` | `GET /up` |
| `app` | `Dockerfile` etapa `runtime` (php-fpm-alpine) | ninguno | `appuser` | puerto FPM 9000 |
| `queue` | misma imagen que `app` | ninguno | `appuser` | proceso `queue:work` |
| `db` | `postgres:17-alpine` | ninguno (`expose: 5432`) | `postgres` | `pg_isready -U -d` |
| `redis` | `redis:8-alpine` (con contraseña) | ninguno (`expose: 6379`) | `redis` | `redis-cli ping` |

Medidas de endurecimiento:

- **Secretos fuera del repositorio:** todo va en `.env` (inyectado con `env_file`), que está en `.gitignore`. En Git solo existe `.env.example`, con valores de demostración.
- **Dockerfile multi-etapa:** `builder` compila `pdo_pgsql`, `redis`, `pcntl` y `opcache` e instala Composer con `--no-dev --optimize`; `runtime` solo copia el código, `vendor/` y las extensiones. La imagen pasó de 841 MB a 210 MB.
- **Sin root:** API y worker corren como `appuser`. El código es de `root` y solo lectura; `appuser` solo escribe en `storage/` y `bootstrap/cache/`. Nginx usa la imagen *unprivileged*.
- **Contenedores limitados:** `cap_drop: [ALL]`, `no-new-privileges` e `init: true` en `web`, `app` y `queue`.
- **Red y puertos:** PostgreSQL y Redis no publican puertos; solo se alcanzan por nombre DNS dentro de `red_backend`.
- **Persistencia:** volúmenes nombrados `pg_data`, `redis_data` (AOF activado) y `app_storage` (facturas PDF compartidas entre API y worker). Sin *bind mounts* de código.
- **Resiliencia:** `restart: unless-stopped` en todos los servicios y `depends_on` con `condition: service_healthy`.
- **Producción:** `APP_ENV=production`, `APP_DEBUG=false`, `php.ini-production`, `expose_php=Off`, `server_tokens off`, cabeceras `X-Frame-Options` y `X-Content-Type-Options`, y tokens Sanctum que caducan (`SANCTUM_EXPIRATION`).

## Verificación

```powershell
docker compose exec app whoami; docker compose exec app id      # appuser, no root
docker compose exec queue whoami                                  # appuser
docker compose port db 5432                                       # error: sin puerto publicado
Test-NetConnection localhost -Port 6379                           # TcpTestSucceeded : False
docker compose logs -f queue                                      # GenerarFactura / NotificarPedido DONE
docker compose stats --no-stream
docker compose down; docker compose up -d                         # los pedidos siguen en PostgreSQL
```

Pruebas automatizadas (necesitan las dependencias de desarrollo, que no van en la imagen):

```powershell
docker build --target builder -t caso_practico-builder .
docker run --rm -v "${PWD}/backend:/app" -w /app caso_practico-builder sh -c "composer install -q && php artisan test"
```

## Informe y evidencias

- Informe U3 T4: [docs/Informe_Caso_Practico_Backend_Pedidos.pdf](docs/Informe_Caso_Practico_Backend_Pedidos.pdf)
- Informe U4 T1 (Docker endurecido): [docs/Informe_U4_Docker_Endurecido.pdf](docs/Informe_U4_Docker_Endurecido.pdf)
- Ficha de verificación cruzada: [docs/Ficha_Verificacion_Cruzada.pdf](docs/Ficha_Verificacion_Cruzada.pdf)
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
| Jobs y colas: correos y facturas PDF | `app/Jobs/GenerarFactura.php` (Dompdf) encadenado con `app/Jobs/NotificarPedido.php`; servicio `queue` en `compose.yaml`, cola en Redis (el correo sale en `docker compose logs`, mailer `log`) |
| Prueba del flujo | `tests/Feature/PedidoFlowTest.php` |

## Simplificaciones

- El pago es simulado: el paso a `pagado` representa la confirmación de la pasarela.
- Las pruebas automatizadas usan SQLite en memoria, donde no existe RLS; la RLS se verifica sobre PostgreSQL (captura 16 del informe).
