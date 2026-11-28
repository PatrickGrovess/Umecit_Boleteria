# UMECIT Experience

MVP académico para explorar eventos universitarios, reservar entradas digitales con código QR y solicitar merchandising. Incluye acceso de estudiantes y administración, panel básico de métricas y base de datos MySQL. No procesa pagos en línea: los pagos y entregas se coordinan manualmente.

[![Instalar Docker Desktop](https://img.shields.io/badge/Instalar-Docker_Desktop-2496ED?logo=docker&logoColor=white)](https://docs.docker.com/desktop/setup/install/windows-install/)

> Proyecto demostrativo e independiente. No representa una plataforma oficial aprobada por UMECIT.

## Requisitos

- Docker Desktop con el motor de contenedores Linux iniciado.
- Git para clonar el repositorio.
- En Windows, Docker Desktop con WSL 2 es la opción recomendada.

## Inicio rápido en Windows

### 1. Instala e inicia Docker Desktop

Usa el botón de instalación de arriba y sigue la [guía oficial para Windows](https://docs.docker.com/desktop/setup/install/windows-install/). Abre Docker Desktop y espera a que indique que el motor está en ejecución.

### 2. Clona el proyecto en una ruta ASCII

En Windows, usa una carpeta sin tildes ni `ñ` —por ejemplo `C:\umecit-boleteria`— para evitar incompatibilidades de BuildKit con rutas locales acentuadas.

```powershell
Set-Location C:\
git clone --branch main https://github.com/PatrickGrovess/Umecit_Boleteria.git Umecit_Boleteria
Set-Location C:\Umecit_Boleteria
```

### 3. Genera la configuración local

```powershell
.\scripts\init.ps1
```

El script crea claves aleatorias y genera las variables de la base de datos y del administrador local. Las guarda en `.env` y `backend/.env`; esos archivos están excluidos de Git. Si PowerShell bloquea la ejecución del script, habilítala solo en la sesión actual:

```powershell
Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
.\scripts\init.ps1
```

### 4. Construye e inicia el MVP

```powershell
docker compose up -d --build
docker compose ps
```

La primera ejecución descarga las imágenes, instala dependencias, prepara MySQL, ejecuta las migraciones y carga datos de demostración. Puede tardar varios minutos. Cuando los servicios estén activos, abre:

- **Aplicación:** [http://localhost:5173](http://localhost:5173)
- **Estado de Laravel:** [http://localhost:8080/up](http://localhost:8080/up)
- **Salud de la API:** [http://localhost:8080/api/v1/health](http://localhost:8080/api/v1/health)

Para acceder como administrador, consulta `ADMIN_EMAIL` y `ADMIN_PASSWORD` en el `.env` local generado. No compartas ese archivo ni publiques sus valores. Los estudiantes pueden crear una cuenta desde la pantalla de registro.

Para ver los registros:

```powershell
docker compose logs -f laravel
```

Para detener los servicios sin borrar la base de datos:

```powershell
docker compose down
```

Los datos de MySQL quedan en un volumen de Docker. No agregues `-v` al comando `down` salvo que quieras eliminar también esos datos.

## Funcionalidades

- Registro e inicio de sesión con Laravel Sanctum, cookies de sesión y protección CSRF.
- Roles de estudiante y administrador.
- Catálogo de eventos y partidos, tipos de entrada y reservas con QR.
- Catálogo de productos, variantes, inventario y solicitudes de compra sin pasarela de pago.
- Validación de entradas y gestión de pedidos desde el panel administrativo.
- Indicadores de participación, ocupación y productos consultados.

## Tecnologías

| Capa | Tecnologías |
|---|---|
| Frontend | React, TypeScript, Vite y Tailwind CSS |
| Backend | Laravel 13, PHP 8.3, API REST y Sanctum |
| Datos | MySQL 8.4 |
| Servidor y desarrollo | Nginx, PHP-FPM, Node.js 22 y Docker Compose |

## Estructura

```text
backend/       API Laravel, servicios, repositorios, modelos, migraciones y seeders
frontend/      Aplicación React y recursos visuales
docker/        Configuración de Nginx, PHP-FPM y Node.js
scripts/       Inicialización local de variables y credenciales
pantalla/      Referencias visuales del MVP
recursos_67/   Recursos gráficos de equipos
```

## Ramas

- `main`: entrega estable del MVP y guía para ejecutarlo.
- `develop`: rama de integración con el sistema completo.

## Aviso académico

Los eventos, precios, inventario y cuentas son datos de demostración. El MVP no procesa tarjetas, Yappy ni otros pagos digitales.
