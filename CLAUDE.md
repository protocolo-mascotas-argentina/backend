# CLAUDE.md

Guidance for Claude Code (and humans) working in this repository.

## Project

**Misión Mascota** reunites lost pets with their families in Argentina. Three post types:
**perdidos** (`LostPet`), **encontrados** (`FoundPet`, in temporary care) and **avistados** (`SeenPet`, seen but not kept).
A matching engine compares lost and found pets by physical traits, distance and dates, with community votes on top.

Stack: Laravel 13, PHP 8.4+, MySQL, Blade + Alpine.js, Tailwind 3, Vite, queues. UI and copy are Spanish (es-AR), translations in `lang/es`.

## Running it

Everything runs through Laravel Sail: prefix PHP, Artisan, Composer and Node commands with `./vendor/bin/sail`.

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
./vendor/bin/sail pnpm run dev
./vendor/bin/sail artisan queue:work          # form processing needs a worker

./vendor/bin/sail artisan test --filter=SomeTest   # run tests one at a time, never in parallel
./vendor/bin/sail bin pint --dirty
./vendor/bin/sail php ./vendor/bin/phpstan analyse
```

Commands worth knowing (`artisan list app` for the rest):

```bash
app:auto-process-forms                 # process pending form submissions
app:process-lost-dog {formSubmissionId} # also process-found-dog / process-seen-dog
app:scan-pet-comparisons / app:scan-pet-sightseeings   # matching engine, lost vs found / sightings
app:check-posts-expiry
app:complete-pet-attributes --dry-run  # AI-fill missing size / coat length / colours
app:extract-pet-features --limit=50 --dry-run   # staff-only señas particulares
app:generate-comparison-thumbnails --missing
app:export-meidam-standard             # render MEIDAM-AR into MEIDAM_PATH/dist
```

## Architecture

**Form pipeline.** A form stores its raw JSON in `FormSubmission` → `ProcessFormSubmissionJob` → `ProcessFactory` picks a
processor (`ProcessLostDog`, `ProcessFoundDog`, `ProcessSeenDog`, …) → it creates the `Pet`, the post, `Contact` and
`Location`, and attaches the photos uploaded to `storage/uploads/{eventId}/`. The `event_id` ties submission, files and
entities together and makes reprocessing idempotent.

**Pet vs post.** `Pet` holds every physical trait; `LostPet` / `FoundPet` / `SeenPet` (morph `petable`) hold the posting:
dates, status, privacy, payment. `$lostPet->pet->breed`, never `$lostPet->breed`. The old `Dog` / `Cat` models are legacy.

**Where code goes.** Business logic in `app/Services/{Domain}`, one-off operations in `app/Actions`, AI agents in
`app/Ai/Agents` (`laravel/ai`). Controllers stay thin. Backed enums live in `app/Enums` and `app/Utils/Enums`
(`PostStatus`, `Species`, `Gender`, `FormType`, …); no magic strings. Most models soft-delete (found posts don't).

**Runtime settings.** Thresholds and feature switches are `spatie/laravel-settings` classes in `app/Settings`
(`MatchingSettings`, `QuickPostSettings`, `PushSettings`, …) edited under `/admin/sistema/*`, not env vars. Many features
ship switched off. A feature that adds a permission needs `RolesPermissionsSeeder` re-run after deploying.

**Images.** Older posts keep files in `storage/uploads/{eventId}/`, newer ones use Spatie Media Library. Always go
through the model helpers (see rules 5 and 11).

**Posts.** Created ACTIVE, expire after 14 days, renewable (free or paid), closed as REUNITED, DECEASED, ADOPTED,
DESISTED or UNREACHABLE. Privacy level 1 public, 2 only users who have posted, 3 hidden on the post but shown to
confirmed matches (rule 19); check with `$post->shouldDisplayContactInfo()`.

Integrations: Google Maps geocoding (`GeoCodeLocation`), reCAPTCHA, Telegram, Instagram Graph API,
Spatie Permission and Activity Log (`activity()->performedOn($model)->log(...)`). Their variables are grouped in `.env.example`.

## Frontend

Blade views only, Alpine.js for behaviour, components in `resources/views/components`. Never write PHP in Blade views.
Globals: `window.Alpine`, `Swal`, `iro`, `CountUp`, `Tagify`, `List`.

## Rules

Each rule below protects something that already broke or would leak. Several are enforced by guard tests.

1. **Characteristics live on `Pet`**, not on the post model.

2. **`FormSubmission.payload` is the source of truth for reprocessing; don't modify it.** The one exception is the admin
   correction screen (`EditSubmissionController`, `permission:system`), which overwrites in place and then re-runs via
   `admin.submissions.reprocess`. Editable keys are in `App\Utils\Forms\SubmissionPayloadSchema`. Pruning (rule 36)
   deletes it for good.

3. **Keep `event_id`** when linking files to pets; it is the only way to find the uploads.

4. **Form processing needs a queue worker**; sync mode breaks geocoding and image processing.

5. **Legacy vs Media Library images**: use `getPictureURL()` / `getThumbnailURL()`, which handle both.

6. **Argentine postal codes** are `XXXX` or `XYYYY` (letter + 4 digits); parse with `App\Utils\Geo\PostalCode`.

7. **Matching thresholds** (`MatchingSettings::comparisonThreshold` / `matchThreshold`): lower means more comparison rows
   or more matches shown. Change carefully.

8. **Check the Spatie traits** a model already uses before writing your own version.

9. **Missing traits are AI-completed, never guessed.** A post without `size`, `coat_length` or `coat_color_*` can't be
   scored, so `App\Actions\CompletePetAttributes` estimates them from the photos (or the description). It runs after every
   new post (`CompletePetAttributesJob`), from triage and from `app:complete-pet-attributes`; it writes through
   `PetTriageValidatorService::patch()` and drops anything below `biz.pet_attributes.min_confidence`. What it filled is in
   `pets.ai_attributes`.

10. **The inbox is open on every post.** `inbox_choice` / `inbox_status` are dead columns. Threads are `conversations` +
    `conversation_participants`; every rule is in `App\Services\Inbox\Inbox`. Unread state is `last_read_message_id` per
    seat, never a timestamp. Messages never reach the bell.

11. **Never read pet photos with `getMedia('photos')`.** Each image has a category and a visibility (1 pública,
    2 reservada, 3 interna). Use `App\Traits\HasClassifiedMedia`: `publicPhotos()` for anything a stranger, preview or PDF
    sees, `visiblePhotos($viewer)` for a known viewer, `allPhotos()` for maintenance. Build URLs with
    `App\Services\Media\MediaGate::url()`, never `$media->getUrl()`: restricted files live on the `media-private` disk.
    `MediaVisibilityGuardTest` enforces it.

12. **Accessory details are private on lost and found posts.** `collar_color`, `collar_description`, `idtag_description`
    and `accesorio` tags prove ownership: only the holder and `view private pet details` see them (sightings stay public).
    Read them through `App\Traits\HasPrivateAccessories` (`public*()` for listings, cache, SEO, PDF, API, MEIDAM;
    `visible*($viewer)` on pages; `viewedThrough($post)` in loops). Matching may read the raw columns.
    `AccessoryPrivacyGuardTest` enforces it.

13. **Accounts without posts are walled on page views.** `RequireUserIntake` sends them to `/contanos-sobre-vos` after
    `IntakeSettings::graceDays`; who is asked is `App\Services\Intake\IntakeGate`. Routes that must never be interrupted
    (posting, paying, messaging, leaving) go in `RequireUserIntake::EXEMPT_ROUTES`.

14. **Creating an account is accepting the terms.** Every signup path calls `App\Actions\AcceptTermsAtSignup` and shows
    `<x-auth.terms-notice />`. A new account-creation path must do both.

15. **Bans list the account's identifiers.** `App\Services\Bans\BanList` stores normalized emails (hashed) and social ids.
    Any path that creates an account, links a social login or changes an email must check it (`App\Rules\NotBannedEmail`).
    Deleting a banned account goes through `App\Services\AccountDeletion\PruneBannedUser`.

16. **Calco print files are frozen and gated.** Masters (`CalcoModelVersion`) are stored byte for byte with their SHA-256;
    a new PNG is a new version. Access rules in `App\Services\Calcos\CalcoAccess`, reviews in `CalcoAccessReview`.
    Packages are purged after `CalcoSettings::packageDays` but rows stay so `/calcos/verificar/{code}` keeps working.

17. **AI calls a person starts are capped by quotas, not paid.** Payments and AI credits were removed (d0a3f555). Photo
    search is limited by `App\Services\PhotoLookup\PhotoLookupQuota`, quick search by
    `App\Services\QuickSearch\QuickSearchQuota`, and the browser extension has its own daily pool
    (`App\Services\Extension\ExtensionAllowance`). Attributes, search index, embeddings, SEO and Huellar are not capped.

18. **Never compare a post's `user_id` with a person.** Ask `App\Policies\PetPostPolicy` with `App\Enums\PetPostAbility`:
    `Own` for what stays with the holder (delete, credentials, calcos, family), `Manage` for running the search (edit,
    photos, messages, matches, status). `PetPostOwnershipGuardTest` enforces it. Lost and found posts have co-managers
    (`HasCoManagers`, rules in `App\Services\Family\PostFamily`) who join through a one-use link; "my posts" lists use
    `LostPet::query()->managedBy($user)`. Co-managers get bell notifications only; emails stay with the holder.

19. **A confirmed match unlocks contact details at any privacy level.** A family managing a post sees the other side's
    contact when their pair reaches `matchThreshold` (or was photo-escalated / rescued) and has a third-party votes balance
    of at least `biz.contact_unlock.min_votes_balance`, counted by `App\Services\Comparison\CommunityVotes`. A sighter's
    "¡es este!" (`SighterVerdicts`) can stand in for score and votes. Every rule is in
    `App\Services\ContactUnlock\ContactUnlockGate`, decided live on every look; `contact_unlocks` is a log for caps, never a
    grant. Contact details never go in emails.

20. **Reputation is a ledger read through the gate.** At most one paw per account (bronze, silver, gold; `restricted` is
    staff/self only). Every change goes through `App\Services\Reputation\ReputationLedger`; automatic signals are synced by
    `ReputationCollector` (`app:rebuild-reputation`, idempotent). Rows are voided, never deleted. Paying alone stops at
    bronze. Gate actions with `ReputationGate`, never by reading the level; show it with `<x-reputation.badge>`.

21. **Velitas are the family's "we're still searching".** Holders and co-managers light candles that burn
    `VelitaSettings::burnHours`; rules in `App\Services\Velitas\Velitas`. A velita renews the post when
    `App\Services\Renewal\RenewalEligibility` says it is due (the only place renewal rules live), otherwise bumps it, and
    answers a pending check-in (`Velitas::keepAlive()` does all that without a velita). The count never orders the wall.

22. **Señas particulares are team-only**, even when visible on a public photo. `App\Actions\ExtractPetFeatures` runs only
    when staff ask, under no quota, and is idempotent via `pets.features_fingerprint`. They are searched only by
    staff (`PetFeatureSearch`), never by public search, `pet_search_documents`, MEIDAM, the MCP or PDFs.
    `PetFeaturePrivacyGuardTest` lists every file allowed to read them; every search and edit is logged.

23. **The quick post form is a wrapper, not a new pipeline.** `/perdidos/publicar` and `/encontrados/publicar`
    (`QuickPostController`, open to guests) write the same `FormType` + payload as the wizards through
    `App\Services\QuickPost\QuickPostPublisher` (`form_id` `quick-*`). Guests get an account on the form
    (`QuickPostAccount`, drafts in `post_drafts`, claimed on login). With `publishBeforeVerify`, unconfirmed accounts
    publish at once and `UnverifiedPosts` holds Telegram, Instagram and alerts until they confirm (hidden after 48 h).
    `RedirectToQuickPost` must stay before `AuthenticatesRequests` in the middleware priority list. After publishing,
    `App\Services\QuickPost\PostCompletion` asks for what's missing at `/mascota/{pet}/completar`. A map pin
    (`location_lat`/`lng`) wins over geocoding.

24. **Handing a post to another account is a staff offer, not a `user_id` edit.** Every rule is in
    `App\Services\Ownership\PostOwnershipTransfer`; `post_ownership_offers` is the history and is never deleted.

25. **Partner cases never bring contact details.** MEIDAM-AR partners with `cases:write` push found cases to
    `POST /meidam/v1/cases` (rules in `App\Services\Exchange\Inbound\InboundCases`). Photos are fetched by
    `InboundPhotoFetcher` (https, public hosts only, no redirects). Published, they are normal `FoundPet`s held by a bot user,
    privacy 3, free text through `PiiRedactor::hideContact()`, never re-exported; contact, messages and unlock are replaced
    by a link to `origin_url` (`$pet->partnerCase()`).

26. **Every outside API call is logged, refused ones too.** `RecordApiRequest` is global; which paths count is
    `App\Enums\ApiSurface`. A new `/api/*` route used by our own pages goes in `ApiSurface::INTERNAL_PREFIXES`. Write and MCP
    bodies are stored only through `PayloadRedactor`; raw rows (they hold IPs) live `ApiMonitorSettings::retentionDays`.

27. **Push is a copy of the bell, decided in one place.** `UserNotifier::send()` writes the bell row and asks
    `App\Services\Push\PushGate`; inbox messages push generic text only (lock screens are public). Devices subscribe only
    from our own card, never the native prompt on load. `/sw.js` is push-only and must never get a `fetch` handler.

28. **The browser extension is a token client of "buscar por foto".** The extension (separate repo) gets a Sanctum token
    from `/extension/conectar` and calls `/api/v1/photo-lookups` and `/api/v1/extension/*` (route names `api.extension.*`,
    kept out of the public OpenAPI). Web and extension both start searches through `StartPhotoLookup`, so credits and quotas
    match. Only `User` tokens authenticate on `auth:sanctum`.

29. **"Vale la pena revisar" links are family-only hints.** Rules in `App\Services\SocialLeads\SocialLeads`; signals are
    read from the person's own search rows, never from the client. Never show them on public pages, MEIDAM, the API or PDFs.

30. **Huellar runs in-process.** `huellar_details` (pets, quick sightings) are filled by `App\Ai\Agents\HuellarAgent`
    through `App\Services\HuellarService` (config `biz.huellar.*`). The stored shape keeps the old API's `{"data": {...}}`
    and English labels (`ColorTranslatorService` maps them). Tests fake it with `HuellarAgent::fake()`.

31. **Phone app cases publish only after the e-mail code.** mm-mobile sends lost/found cases to `POST /api/v1/app-cases`,
    signed with the phone's Ed25519 key (`App\Services\MobileApp\AppCaseSignature`). They wait in a `PostDraft`
    (`app_case_submissions`, purged after 7 days) until the code or the e-mailed link confirms the address; then
    `AppCaseSubmissions` creates or finds the account and publishes through `QuickPostPublisher` (`form_id` `app-*`). The
    code never logs anyone in. Only the same key may close the post (`AppCaseClosing`) or send its weekly heartbeat
    (`AppCaseHeartbeat`, `POST …/{token}/heartbeat`): a velita, or `Velitas::keepAlive()` when none can be lit. The
    status carries `heartbeat_at`, so a velita lit on the site counts on the phone too. Switch: `MobileAppSettings`.

32. **The site relays phone app knocks without reading them.** `POST /api/v1/app-relay/knocks` takes knocks signed by
    their sender (`['k',1,case,re,t,au,box]`, CBOR, read by `App\Services\MobileApp\MiniCbor`); `KnockRelay` checks
    shape, clock, signature and the phones' caps, and keeps the tuple byte for byte in `app_relay_knocks` (60 days, then
    `model:prune`). `…/knocks/pull`, signed by the asking key, returns replies to that key and knocks on the cases it
    names. The box is sealed to the recipient: never try to open, log or index it. Optional on both ends: phones opt in
    from Ajustes, and `MobileAppSettings::relayKnocks` (off at deploy) refuses new knocks while still delivering held ones.

33. **Seen cases from the phone app become quick sightings, nothing more.** `POST /api/v1/app-sightings` takes a seen
    case (MEIDAM-AR JSON) and its photos, signed by the phone key (`sighting`: case SHA-256, photo SHA-256s), and
    `AppSightings` keeps it as a `QuickSightseeing` (`form_id` `mm-app-sighting-v1`, visibility Auth, no user, no
    contact) for staff to review like the web form's. Once per `app_author_key` + `app_case_id`: a resend answers with
    the one kept. Phones send by default and can opt out in Ajustes; `MobileAppSettings::acceptSightings` (on at deploy)
    refuses new ones and the config's `sightings` tells the app to stop.

34. **Phone app removals are signed and never lifted.** Reports from mm-mobile land in `app_moderation_reports`; staff
    remove a case, a photo or a key at `/admin/app-movil/denuncias` (`moderate app content`). Every rule is in
    `App\Services\MobileApp\AppModeration`; tombstones are signed by `AppModerationKey` under a certificate from the
    app's offline root key (`MOBILE_APP_MODERATION_KEY` / `_CERT`, `app:mobile-moderation-key`). Phones refuse what a
    tombstone names, so there is no undo. Report content and photos (media-private) are purged 30 days after review.

35. **The site vouches for phone keys only by signed attestation.** `POST /api/v1/app-trust/attestation` (request
    signed `attest` by the key itself) returns what `App\Services\MobileApp\AppTrust` counts: that key's app cases
    verified by e-mail and how many ended reunited, signed by `AppModerationKey` with prefix `mm-attest/1` (never the
    moderation prefix), 90 days. 404 with no verified case or after an author removal. No account data in it.

36. **Old posts become tombstones.** `App\Services\Pruning\PetPostPruner` compacts a post into `pet_post_tombstones`
    (no user, contact or free text; one ~200px public photo on `media-private`, staff-only, kept forever) and deletes it
    with everything linked: pet, media, pairs, source quick sighting and submission, conversations, logs, search data, and
    the contact and location when no other post uses them. Ledgers (reputation, AI credits, ownership offers) stay.
    Eligibility per kind is a `PrunePolicy` (only `SeenPostPrunePolicy` today: quiet `PruningSettings::seenAfterDays`, no
    open pair, never a reunion, pet without another post). Anything measuring usage counts live + tombstones through
    `App\Services\Reporting\PostCounts`. Pruned profile URLs answer 410; app sightings answer `archived`.
    `app:prune-pet-posts --dry-run` first; switch off at deploy, settings at `/admin/sistema/archivo`.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to enhance the user's satisfaction building Laravel applications.

## Foundational Context
This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.5.9
- laravel/framework (LARAVEL) - v13
- laravel/prompts (PROMPTS) - v0
- laravel/sanctum (SANCTUM) - v4
- larastan/larastan (LARASTAN) - v3
- laravel/breeze (BREEZE) - v2
- laravel/mcp (MCP) - v0
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- phpunit/phpunit (PHPUNIT) - v12
- alpinejs (ALPINEJS) - v3
- prettier (PRETTIER) - v3
- tailwindcss (TAILWINDCSS) - v3

## Conventions
- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts
- Do not create verification scripts or tinker when tests cover that functionality and prove it works. Unit and feature tests are more important.

## Application Structure & Architecture
- Stick to existing directory structure - don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling
- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `vendor/bin/sail npm run build`, `vendor/bin/sail npm run dev`, or `vendor/bin/sail composer run dev`. Ask them.

## Replies
- Be concise in your explanations - focus on what's important rather than explaining obvious details.

## Documentation Files
- You must only create documentation files if explicitly requested by the user.


=== boost rules ===

## Laravel Boost
- Laravel Boost is an MCP server that comes with powerful tools designed specifically for this application. Use them.

## Artisan
- Use the `list-artisan-commands` tool when you need to call an Artisan command to double check the available parameters.

## URLs
- Whenever you share a project URL with the user you should use the `get-absolute-url` tool to ensure you're using the correct scheme, domain / IP, and port.

## Tinker / Debugging
- You should use the `tinker` tool when you need to execute PHP to debug code or query Eloquent models directly.
- Use the `database-query` tool when you only need to read from the database.

## Reading Browser Logs With the `browser-logs` Tool
- You can read browser logs, errors, and exceptions using the `browser-logs` tool from Boost.
- Only recent browser logs will be useful - ignore old logs.

## Searching Documentation (Critically Important)
- Boost comes with a powerful `search-docs` tool you should use before any other approaches. This tool automatically passes a list of installed packages and their versions to the remote Boost API, so it returns only version-specific documentation specific for the user's circumstance. You should pass an array of packages to filter on if you know you need docs for particular packages.
- The 'search-docs' tool is perfect for all Laravel related packages, including Laravel, Livewire, Filament, Tailwind, Pest, Nova, Nightwatch, etc.
- You must use this tool to search for Laravel-ecosystem documentation before falling back to other approaches.
- Search the documentation before making code changes to ensure we are taking the correct approach.
- Use multiple, broad, simple, topic based queries to start. For example: `['rate limiting', 'routing rate limiting', 'routing']`.
- Do not add package names to queries - package information is already shared. For example, use `test resource table`, not `filament 4 test resource table`.

### Available Search Syntax
- You can and should pass multiple queries at once. The most relevant results will be returned first.

1. Simple Word Searches with auto-stemming - query=authentication - finds 'authenticate' and 'auth'
2. Multiple Words (AND Logic) - query=rate limit - finds knowledge containing both "rate" AND "limit"
3. Quoted Phrases (Exact Position) - query="infinite scroll" - Words must be adjacent and in that order
4. Mixed Queries - query=middleware "rate limit" - "middleware" AND exact phrase "rate limit"
5. Multiple Queries - queries=["authentication", "middleware"] - ANY of these terms


=== php rules ===

## PHP

- Always use curly braces for control structures, even if it has one line.

### Constructors
- Use PHP 8 constructor property promotion in `__construct()`.
    - <code-snippet>public function __construct(public GitHub $github) { }</code-snippet>
- Do not allow empty `__construct()` methods with zero parameters.

### Type Declarations
- Always use explicit return type declarations for methods and functions.
- Use appropriate PHP type hints for method parameters.

<code-snippet name="Explicit Return Types and Method Params" lang="php">
protected function isAccessible(User $user, ?string $path = null): bool
{
    ...
}
</code-snippet>

## Comments
- Prefer PHPDoc blocks over comments. Never use comments within the code itself unless there is something _very_ complex going on.

## PHPDoc Blocks
- Add useful array shape type definitions for arrays when appropriate.

## Enums
- Typically, keys in an Enum should be TitleCase. For example: `FavoritePerson`, `BestLake`, `Monthly`.


=== sail rules ===

## Laravel Sail

- This project runs inside Laravel Sail's Docker containers. You MUST execute all commands through Sail.
- Start services using `vendor/bin/sail up -d` and stop them with `vendor/bin/sail stop`.
- Open the application in the browser by running `vendor/bin/sail open`.
- Always prefix PHP, Artisan, Composer, and Node commands** with `vendor/bin/sail`. Examples:
- Run Artisan Commands: `vendor/bin/sail artisan migrate`
- Install Composer packages: `vendor/bin/sail composer install`
- Execute node commands: `vendor/bin/sail npm run dev`
- Execute PHP scripts: `vendor/bin/sail php [script]`
- View all available Sail commands by running `vendor/bin/sail` without arguments.


=== tests rules ===

## Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `vendor/bin/sail artisan test` with a specific filename or filter.


=== laravel/core rules ===

## Do Things the Laravel Way

- Use `vendor/bin/sail artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using the `list-artisan-commands` tool.
- If you're creating a generic PHP class, use `vendor/bin/sail artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Database
- Always use proper Eloquent relationship methods with return type hints. Prefer relationship methods over raw queries or manual joins.
- Use Eloquent models and relationships before suggesting raw database queries
- Avoid `DB::`; prefer `Model::query()`. Generate code that leverages Laravel's ORM capabilities rather than bypassing them.
- Generate code that prevents N+1 query problems by using eager loading.
- Use Laravel's query builder for very complex database operations.

### Model Creation
- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `list-artisan-commands` to check the available options to `vendor/bin/sail artisan make:model`.

### APIs & Eloquent Resources
- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

### Controllers & Validation
- Always create Form Request classes for validation rather than inline validation in controllers. Include both validation rules and custom error messages.
- Check sibling Form Requests to see if the application uses array or string based validation rules.

### Queues
- Use queued jobs for time-consuming operations with the `ShouldQueue` interface.

### Authentication & Authorization
- Use Laravel's built-in authentication and authorization features (gates, policies, Sanctum, etc.).

### URL Generation
- When generating links to other pages, prefer named routes and the `route()` function.

### Configuration
- Use environment variables only in configuration files - never use the `env()` function directly outside of config files. Always use `config('app.name')`, not `env('APP_NAME')`.

### Testing
- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `vendor/bin/sail artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

### Vite Error
- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `vendor/bin/sail npm run build` or ask the user to run `vendor/bin/sail npm run dev` or `vendor/bin/sail composer run dev`.


=== laravel/v11 rules ===

## Laravel 11

- Use the `search-docs` tool to get version specific documentation.
- This project upgraded from Laravel 10 without migrating to the new streamlined Laravel 11 file structure.
- This is **perfectly fine** and recommended by Laravel. Follow the existing structure from Laravel 10. We do not to need migrate to the Laravel 11 structure unless the user explicitly requests that.

### Laravel 10 Structure
- Middleware typically live in `app/Http/Middleware/` and service providers in `app/Providers/`.
- There is no `bootstrap/app.php` application configuration in a Laravel 10 structure:
    - Middleware registration is in `app/Http/Kernel.php`
    - Exception handling is in `app/Exceptions/Handler.php`
    - Console commands and schedule registration is in `app/Console/Kernel.php`
    - Rate limits likely exist in `RouteServiceProvider` or `app/Http/Kernel.php`

### Database
- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.
- Laravel 11 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models
- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

### New Artisan Commands
- List Artisan commands using Boost's MCP tool, if available. New commands available in Laravel 11:
    - `vendor/bin/sail artisan make:enum`
    - `vendor/bin/sail artisan make:class `
    - `vendor/bin/sail artisan make:interface `

### Blade Views
- Avoid using php in blade views, instead use classes and/or components where appropriate.

=== pint/core rules ===

## Laravel Pint Code Formatter

- You must run `vendor/bin/sail bin pint --dirty` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/sail bin pint --test`, simply run `vendor/bin/sail bin pint` to fix any formatting issues.


=== phpunit/core rules ===

## PHPUnit Core

- This application uses PHPUnit for testing. All tests must be written as PHPUnit classes. Use `vendor/bin/sail artisan make:test --phpunit {name}` to create a new test.
- If you see a test using "Pest", convert it to PHPUnit.
- Every time a test has been updated, run that singular test.
- When the tests relating to your feature are passing, ask the user if they would like to also run the entire test suite to make sure everything is still passing.
- Tests should test all of the happy paths, failure paths, and weird paths.
- You must not remove any tests or test files from the tests directory without approval. These are not temporary or helper files, these are core to the application.

### Running Tests
- Run the minimal number of tests, using an appropriate filter, before finalizing.
- To run all tests: `vendor/bin/sail artisan test`.
- To run all tests in a file: `vendor/bin/sail artisan test tests/Feature/ExampleTest.php`.
- To filter on a particular test name: `vendor/bin/sail artisan test --filter=testName` (recommended after making a change to a related file).


=== tailwindcss/core rules ===

## Tailwind Core

- Use Tailwind CSS classes to style HTML, check and use existing tailwind conventions within the project before writing your own.
- Offer to extract repeated patterns into Blade components that match the project's conventions
- Think through class placement, order, priority, and defaults - remove redundant classes, add classes to parent or child carefully to limit repetition, group elements logically
- You can use the `search-docs` tool to get exact examples from the official documentation when needed.

### Spacing
- When listing items, use gap utilities for spacing, don't use margins.

    <code-snippet name="Valid Flex Gap Spacing Example" lang="html">
        <div class="flex gap-8">
            <div>Superior</div>
            <div>Michigan</div>
            <div>Erie</div>
        </div>
    </code-snippet>


### Dark Mode
- If existing pages and components support dark mode, new pages and components must support dark mode in a similar way, typically using `dark:`.


=== tailwindcss/v3 rules ===

## Tailwind 3

- Always use Tailwind CSS v3 - verify you're using only classes supported by this version.
</laravel-boost-guidelines>
