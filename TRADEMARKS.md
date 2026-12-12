# Marcas y material de terceros

La licencia AGPL-3.0 cubre el **código**, con los términos adicionales de
[`ANEXO-LICENCIA.md`](ANEXO-LICENCIA.md) (entre ellos, el crédito visible "Funciona con Misión Mascota",
que es un aviso de autoría y no una licencia de marca). No cubre:

## Marca Misión Mascota

El nombre "Misión Mascota", el dominio misionmascota.org, los logos (`public/img/logo/`), el diseño de los
afiches y calcos, y las cuentas de redes sociales asociadas identifican al servicio original.

Podés usarlos para referirte al proyecto ("basado en Misión Mascota"). No podés usarlos para presentar un
fork como si fuera el servicio original. Si publicás una instancia propia:

- cambiá el nombre (`APP_NAME`), los logos y los datos de contacto;
- configurá tus propias URLs, e-mails y teléfonos (`APP_URL`, `BIZ_CONTACT_EMAIL`, `BIZ_OWN_HOSTS`,
  `GOOGLE_ANALYTICS_ID`, `BIZ_WHATSAPP_SUPPORT_PHONE`, `DONATIONS_CAFECITO_URL`,
  `BIZ_WHATSAPP_CHANNEL_URL`, `MEIDAM_CANONICAL_URL`, `INSTAGRAM_PUBLISHING_USERNAME`, etc.);
- apuntá `BIZ_SOURCE_CODE_URL` a tu repositorio: la AGPL te pide ofrecer a tus usuarios el código que
  corrés, con tus cambios, y el pie de página lo enlaza;
- reemplazá los textos legales de `resources/legal/` (términos y privacidad): están redactados para el
  servicio original.

## Material de terceros

- Notas de prensa (`config/press.php`): las capturas son de cada medio y no se incluyen en el repositorio;
  la página `/prensa` muestra la nota sin imagen si falta el archivo.
- `resources/fonts/`: tipografías con sus propias licencias (Roboto Condensed: SIL Open Font License 1.1, ver `OFL.txt`; DejaVu Sans Mono: licencia de Bitstream Vera).
- Dependencias de Composer y npm: cada una bajo su propia licencia.
