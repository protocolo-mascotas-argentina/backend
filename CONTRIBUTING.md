# Contribuir

Gracias por querer ayudar. El sitio está en español (es-AR) y el código sigue las convenciones de Laravel.

## Antes de empezar

- Leé [`CLAUDE.md`](CLAUDE.md): explica la arquitectura y las reglas que no se ven a simple vista
  (privacidad de contacto, fotos y accesorios, quién puede actuar sobre un aviso, créditos de IA).
- Para cambios grandes, abrí primero un issue y contá qué querés hacer.

## Cómo trabajar

1. Hacé un fork y una rama desde `main`.
2. Levantá el entorno con Sail (ver README).
3. Todo cambio lleva un test (PHPUnit, en `tests/Feature` salvo que sea lógica pura).
4. Corré los tests que tocan tu cambio: `./vendor/bin/sail artisan test --filter=...`.
5. Formateá: `./vendor/bin/sail bin pint --dirty`.
6. Abrí el pull request explicando el porqué del cambio.

## Convenciones

- Controllers finos; la lógica va en `app/Services` o `app/Actions`.
- Nada de PHP crudo en las vistas Blade.
- Enums con respaldo en vez de strings mágicos.
- Nunca leas fotos con `getMedia('photos')`, nunca compares `user_id` de un aviso contra una persona:
  usá los accesos que indica `CLAUDE.md`. Los tests de guarda fallan si no.
- Las variables de entorno solo se leen en `config/`.

## Licencia de las contribuciones

Al enviar un pull request aceptás que tu contribución se publique bajo la licencia del proyecto
(AGPL-3.0-or-later) con los términos adicionales de [`ANEXO-LICENCIA.md`](ANEXO-LICENCIA.md).
