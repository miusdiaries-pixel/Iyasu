# Iyasu

Plataforma de seguimiento psicosocial para comunidades educativas. La usan
administradores, profesionales de la salud y pacientes (estudiantes), y permite
gestionar citas, historias clínicas, recomendaciones, un muro de publicaciones y
un chat anónimo.

> **Estado:** en reconstrucción profesional sobre Laravel, PostgreSQL y Docker
> (rama `refactor/laravel`). La versión original sigue en
> `Iyasu-chat_corregido/` como referencia y se eliminará al terminar.
> Consulta [`docs/PLAN.md`](docs/PLAN.md) y
> [`docs/DIAGNOSTICO.md`](docs/DIAGNOSTICO.md).

## Requisitos

- Windows, macOS o Linux con [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- Git

No necesitas instalar PHP, Composer ni PostgreSQL: todo corre dentro de Docker.

## Puesta en marcha

Desde la carpeta del proyecto, en PowerShell:

```powershell
.\scripts\instalar.ps1
```

El script crea tu archivo `.env` (con una contraseña de base de datos aleatoria),
construye las imágenes, arranca los servicios y ejecuta las pruebas. Se puede
repetir sin problema.

| Qué | Dónde |
|---|---|
| Aplicación | http://localhost:8080 |
| Correos de prueba (Mailpit) | http://localhost:8025 |

## Uso diario

```powershell
docker compose up -d                              # encender
docker compose down                               # apagar
docker compose exec app php artisan test          # pruebas automáticas
docker compose exec app ./vendor/bin/pint         # ordenar el estilo del código
docker compose exec app ./vendor/bin/phpstan analyse   # análisis de calidad
```

## Seguridad

- Las credenciales viven solo en `.env`, que nunca se sube al repositorio.
- `.env.example` muestra qué variables existen, sin valores reales.
- Los correos de prueba se quedan en Mailpit y no salen a internet.

## Estructura

| Carpeta | Contenido |
|---|---|
| `docker/` | Configuración de PHP y del servidor web |
| `scripts/` | Scripts de instalación |
| `docs/` | Diagnóstico y plan de reconstrucción |
| `Iyasu-chat_corregido/` | Versión original (temporal) |
