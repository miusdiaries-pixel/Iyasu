# Diagnóstico de Iyasu (estado inicial)

Iyasu es una plataforma de seguimiento psicosocial para comunidades educativas.
La usan tres tipos de personas: administradores, profesionales de la salud y
pacientes (estudiantes). Incluye citas, historias clínicas con PDF,
recomendaciones, un muro de publicaciones y un chat anónimo.

Este documento describe cómo estaba el proyecto antes de la reconstrucción
(carpeta `Iyasu-chat_corregido/`).

## Lo que ya estaba bien

- El inicio de sesión verifica la contraseña con `password_verify` y renueva la
  sesión (`session_regenerate_id`).
- La mayoría de las consultas usan sentencias preparadas.
- La base de datos separa a las personas por tipo (usuario → paciente,
  profesional, administrador) y usa llaves foráneas con `ON DELETE`.

## Problemas encontrados

### Seguridad (prioridad alta)

| Hallazgo | Detalle |
|---|---|
| Credenciales en el código | La contraseña de aplicación de Gmail estaba escrita en al menos 3 archivos. Ya fue revocada. La conexión a la base de datos usa `root` sin contraseña y está copiada 3 veces. |
| SQL armado con datos del usuario | 2 casos confirmados (`controlador-chat/logout.php`, `vistas-chat/chat.php`). Hay 9 archivos más con consultas directas que se deben revisar uno a uno. |
| Endpoints sin control de acceso | Unos 27 controladores no mencionan la sesión ni el rol, incluidos varios de administración (`editar_*`, `get_usuarios`, `toggle_status`, `get_reportes`). Algunos son públicos a propósito (registro, recuperar contraseña); el resto se verifica uno a uno. |
| Sin protección CSRF | Ningún formulario usa token. |
| CORS abierto | La API del chat responde con `Access-Control-Allow-Origin: *`. |
| Datos sensibles | Las historias clínicas se guardan sin cifrar. Hay posibles menores de edad, por lo que aplica la Ley 1581 de 2012 (habeas data). |

### Arquitectura

- PHP "plano" sin framework: unos 200 archivos PHP sueltos, con lógica, SQL y
  HTML mezclados.
- Sin programación orientada a objetos, sin pruebas automáticas, sin Docker, sin
  README y sin archivo `.env`.
- Nombres que no dicen qué hacen: `Iyasu1.php … Iyasu17.php`,
  `estilo1.css … estilo17.css`, `script1.js … script17.js`.

### Base de datos (17 tablas)

- `documento` es `INT UNSIGNED`: puede desbordarse con documentos de 10 o más
  dígitos. Debe ser texto.
- `mensajes_chat` no tiene llaves foráneas ni índices.
- El script SQL hace `DROP DATABASE` y no hay migraciones.

### Higiene del repositorio

- Archivos de depuración y de prueba (`debug_log.txt`, `test_tcpdf.php`,
  `test_pareja.php`).
- Fotos de perfil de prueba commiteadas (ya eliminadas) y librerías de
  terceros dentro del repo.

## Estado de las correcciones

| Hallazgo | Estado |
|---|---|
| Contraseña de Gmail expuesta | Revocada |
| Fotos de prueba y `.gitignore` | Hecho (patch 0001) |
| Todo lo demás | Se corrige en la reconstrucción (ver `PLAN.md`) |
