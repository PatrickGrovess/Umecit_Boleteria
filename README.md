# UMECIT Experience

MVP de demostración para eventos, reservas de entradas QR y solicitudes de merchandising universitario. El producto usa una identidad provisional y no representa una plataforma oficial aprobada por UMECIT.

## Requisitos

- Docker Desktop con motor Linux activo y Docker Compose.
- Node.js 22 y PHP 8.3 solo si quieres ejecutar herramientas directamente en el host.
- En Windows, PowerShell 7 recomendado.

## Inicio local

La primera vez, genera las variables locales y claves aleatorias:

```powershell
./scripts/init.ps1
```

Después, desde la raíz del proyecto:

```bash
docker compose up --build
```

El frontend con Vite queda en `http://localhost:5173`; el backend y el health check están en `http://localhost:8080` y `http://localhost:8080/up`. MySQL solo escucha en `127.0.0.1:3307`. Para detener los servicios usa `Ctrl+C`; para iniciarlos en segundo plano agrega `-d`.

Las variables y contraseñas locales se guardan en `.env` y `backend/.env`, ambos ignorados por Git. El administrador inicial se crea desde `ADMIN_EMAIL` y `ADMIN_PASSWORD` del `.env` raíz. No hay contraseñas predeterminadas. En el seed local, el usuario puede ver sus credenciales en ese archivo.

## Flujos disponibles

- Registro e inicio de sesión con Sanctum SPA, cookies de sesión HttpOnly y CSRF.
- Catálogo de eventos con filtros por categoría, búsqueda y detalle.
- Tipos de entrada con aforo global y por categoría; reservas múltiples en una transacción.
- QR individual con secreto aleatorio, hash SHA-256 y valor cifrado para consulta del propietario.
- QR visible solo para entradas gratuitas o con pago manual confirmado; validación administrativa de un solo uso.
- Boleto PDF privado por propietario y opción de compartir información pública del evento por WhatsApp.
- Catálogo de productos con variantes y stock por SKU.
- Carrito mixto temporal en React; una operación crea las reservas y solicitudes sin procesar pagos.
- Confirmación administrativa de inventario, registro manual de pago y retiro.
- Panel con ocupación, reservas, ingresos registrados, productos consultados y solicitudes pendientes.

No se procesan tarjetas, Yappy, descuentos automáticos, comisiones ni paquetes. La sección de paquetes es informativa y no contratable. Las solicitudes de productos no descuentan stock hasta ser confirmadas; esa confirmación vuelve a comprobar el inventario bajo bloqueo transaccional.

## API principal

La API está versionada bajo `/api/v1`:

- `GET /events`, `GET /events/{slug}`, `GET /events/{id}/ticket-types`
- `POST /events/{id}/reservations`, `GET /tickets`, `GET /tickets/{uuid}`, `GET /tickets/{uuid}/download`
- `POST /checkout/reservations`, `GET /orders`, `GET /products`, `GET /products/{slug}`
- `/admin/events`, `/admin/ticket-types`, `/admin/products`, `/admin/orders`, `/admin/users`, `/admin/tickets/check-in`, `/admin/dashboard`
- Las rutas de sesión son `GET /sanctum/csrf-cookie`, `POST /register`, `POST /login` y `POST /logout`.

Las solicitudes administrativas se protegen en el backend con Sanctum y rol activo. Los secretos QR se devuelven solo al usuario propietario y no se escriben en logs.

## Datos de demostración

El seeder crea eventos deportivos, académicos y culturales a partir del 14 de noviembre de 2026 y seis productos de ejemplo con variantes. Los precios e inventarios son datos demostrativos, no una oferta comercial oficial. El seeder es idempotente y se ejecuta al iniciar Laravel cuando `APP_ENV=local`.

## Comprobaciones

Con los contenedores activos:

```bash
docker compose config
docker compose ps
docker compose exec laravel php artisan migrate:status
docker compose exec laravel php artisan route:list
docker compose exec laravel php artisan test
docker compose exec node npm run build
```

Sin Docker, en `backend/` se puede ejecutar `php artisan test` (PHP debe tener `pdo_sqlite`) y, en `frontend/`, `npm run build`.

## Estructura

```text
backend/       Laravel 13, API, servicios, repositorios, migraciones y seeders
frontend/      React + TypeScript + Vite + Tailwind CSS 4
docker/        PHP-FPM, Node y Nginx para desarrollo
pantalla/      Referencias visuales originales
recursos_67/   Logos de equipos provistos para la maqueta
```

## Problemas frecuentes

- **MySQL no inicia:** verifica que Docker Desktop esté ejecutando el motor Linux y que el puerto local 3307 esté libre.
- **El administrador no puede entrar:** revisa `ADMIN_EMAIL` y `ADMIN_PASSWORD` en `.env`; el seeder no usa credenciales fijas.
- **No llega el login o CSRF:** abre el sitio en `http://localhost:5173`, no alternes entre `localhost` y `127.0.0.1`, y comprueba que Nginx y Laravel estén activos.
- **La cámara no abre:** habilita permisos de cámara o utiliza la entrada manual del payload QR.
- **Se agotó una categoría:** el servidor vuelve a comprobar el aforo en el momento de reservar; actualiza la página para ver la disponibilidad vigente.

## Alcance y preparación para producción

Esta configuración Docker es de desarrollo local. Antes de un piloto real se deben revisar dominios y cookies Secure, TLS, almacenamiento y respaldo MySQL, monitoreo, políticas de privacidad, retención de datos, procedimientos de cancelación/reembolso, proceso de cobro manual, seguridad de operación QR y aceptación institucional. No se simulan descuentos ni pagos y no se integra un proveedor externo.
