# Misión Mascota

Plataforma de reencuentro de mascotas para Argentina. Corre en producción en
[misionmascota.org](https://misionmascota.org).

*Pet reunification platform for Argentina (Laravel). Code, UI and docs are in Spanish (es-AR).*

## Qué hace

- **Avisos** de mascotas perdidas, encontradas y avistadas, con fotos, ubicación y privacidad por niveles.
- **Motor de coincidencias**: compara perdidas contra encontradas por rasgos físicos, distancia y fechas,
  con validación de la comunidad (votos).
- **Búsqueda por foto y búsqueda en lenguaje natural**, con IA (Gemini / Azure OpenAI) gobernada por créditos.
- **Mensajería interna**, notificaciones (campana, e-mail, Web Push), familias que co-gestionan un aviso.
- **MEIDAM-AR**: estándar abierto de intercambio de datos de mascotas
  ([spec](https://github.com/protocolo-mascotas-argentina/MEIDAM-AR)), API pública y servidor MCP.

## Stack

Laravel 13 · PHP 8.4+ · MySQL 8 · Blade + Alpine.js · Tailwind 3 · Vite · Laravel Sail (Docker).

Integraciones: Google Maps (geocoding), reCAPTCHA, Telegram, Instagram Graph API, MailerLite,
MaxMind GeoLite2, Rollbar.

## Levantarlo en local

Requisitos: Docker y Composer (o PHP 8.4+ local para el primer `composer install`).

```bash
git clone https://github.com/protocolo-mascotas-argentina/backend.git
cd backend
cp .env.example .env
composer install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan db:seed --class=DogBreedsSeeder
./vendor/bin/sail artisan db:seed --class=CatBreedsSeeder
./vendor/bin/sail pnpm install
./vendor/bin/sail pnpm run dev
```

El procesamiento de formularios necesita un worker de colas:

```bash
./vendor/bin/sail artisan queue:work
```

Para entrar al panel (`/admin`), registrá una cuenta y dale el rol `root`:

```bash
./vendor/bin/sail artisan tinker --execute="App\\Models\\User::where('email', 'vos@example.com')->first()->assignRole('root');"
```

Las variables de `.env.example` están agrupadas por integración: completá solo las que vayas a usar.
Varias funciones nuevas arrancan apagadas y se encienden desde `/admin/sistema/*`.

## Tests

```bash
./vendor/bin/sail artisan test
./vendor/bin/sail artisan test --filter=NombreDelTest
./vendor/bin/sail bin pint
```

## Documentación para desarrollo

[`CLAUDE.md`](CLAUDE.md) es la guía de arquitectura: modelo de datos, pipeline de formularios, reglas de
privacidad y trampas comunes. Sirve tanto para personas como para agentes de código. Léela antes de tocar
cualquier cosa que muestre datos de contacto, fotos o accesorios: esas reglas tienen tests de guarda.

## Contribuir

Ver [CONTRIBUTING.md](CONTRIBUTING.md). Para reportar una vulnerabilidad, ver [SECURITY.md](SECURITY.md).

## Licencia

Código bajo [GNU Affero General Public License v3.0 o posterior](LICENSE), con los términos adicionales
del [anexo](ANEXO-LICENCIA.md):

- se entrega **"tal cual es"**: sin garantía y sin responsabilidad de los autores por su uso;
- toda instancia muestra el crédito **"Funciona con Misión Mascota"** con enlace a este repositorio;
- no se presenta un fork como el servicio original.

Si corrés una versión modificada como servicio, tenés que publicar su código fuente. El uso comercial está
permitido; el anexo pide además principios de bienestar animal y de privacidad para cualquier uso.

El nombre **Misión Mascota**, los logos y la identidad visual **no** están incluidos en la licencia: ver
[TRADEMARKS.md](TRADEMARKS.md). Si publicás un fork, cambiale el nombre y la marca.
