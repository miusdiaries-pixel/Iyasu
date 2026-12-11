# Plan de reconstrucción de Iyasu

## Decisión técnica

**Laravel (PHP) + PostgreSQL + Docker.**

- Las vistas actuales ya son PHP con HTML: pasan a Blade casi una a una y se
  reutilizan el CSS, el JavaScript y las imágenes.
- Laravel trae lo necesario: validación con mensajes en español, roles y
  permisos (Policies), límite de intentos de inicio de sesión, protección CSRF
  y XSS, correos, tareas programadas (recordatorios), cifrado de campos
  (historias clínicas) y pruebas automáticas.
- Django habría sido una alternativa igual de sólida, pero exigía reescribir
  todo sin ganar seguridad.

## Supuestos

- Base de datos PostgreSQL.
- Reescritura por módulos en la rama `refactor/laravel`. Laravel va en la raíz
  del repo; la carpeta `Iyasu-chat_corregido/` se conserva como referencia y se
  elimina al final.
- No hay datos reales que migrar: se parte de seeders con datos ficticios.
- Se mantienen todas las funciones actuales. El chat anónimo se conserva con
  protecciones adicionales para menores.

## Forma de trabajo

- Cambios pequeños y verificables, entregados como patches numerados.
- Cada patch incluye pruebas cuando aplica y se prueba antes de entregarlo.
- Las credenciales viven solo en `.env` (nunca en el código ni en el repo).

## Etapas (de mayor a menor prioridad)

| # | Etapa | Resultado |
|---|---|---|
| 0 | Seguridad urgente | Clave de Gmail revocada. Fotos de prueba y `.gitignore` (hecho). |
| 1 | Cimientos | Laravel, `docker-compose` (app, PostgreSQL, correo de prueba), `.env.example`, README, CI y análisis de calidad. |
| 2 | Base de datos | Migraciones de las 17 tablas corregidas (llaves, índices, restricciones), modelos y seeders completos. |
| 3 | Acceso y seguridad | Inicio de sesión por documento, límite de intentos, roles y permisos, recuperación de contraseña, cambio de correo, consentimiento de datos. |
| 4 | Módulos por rol | Paciente, luego profesional (agenda, historias clínicas cifradas, PDF) y luego administrador, con validaciones y pruebas. |
| 5 | Chat anónimo | Moderación, bloqueo y reporte, y protección de menores. |
| 6 | Interfaz y accesibilidad | Diseño responsivo, contraste, uso con teclado y lenguaje sencillo. |
| 7 | Calidad y operación | Cobertura de pruebas, paginación, errores sin detalles técnicos, registro de quién ve las historias clínicas y copias de seguridad. |
| 8 | Sustentación final | Documento y guion de presentación. |
