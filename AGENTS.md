# AGENTS.md

Canonical instructions for AI coding agents (GitHub Copilot, Cursor, Claude Code, OpenCode, Codex, and similar tools) working in this repository. Read this file before changing code.

If a request conflicts with this file, ask the user before proceeding.

---

## 1. Project snapshot

- **Name:** `yllumi/sayagi-svelte-boilerplate`
- **Purpose:** reusable starter for new Webman applications with the sayagi admin panel and a SvelteKit SPA.
- **Backend:** PHP >= 8.2, Webman 2.2, Workerman 5.
- **Admin:** `yllumi/sayagi` 0.7.x (PHP + Bootstrap/Alpine, session auth, headless CMS + REST API).
- **Frontend:** SvelteKit 2 + Svelte 5 + TypeScript 5.9 + Tailwind CSS 4 + daisyUI 5 PWA, built with `@sveltejs/adapter-static` in SPA mode (`ssr = false`, `prerender = false`, `fallback: 'index.html'`). The shipped frontend is a regular web app with SvelteKit history routes.
- **Database:** MySQL 8 / MariaDB only. Redis is required for the sayagi Redis browser and optional for cache/session.
- **Ports (dev):** Webman `:8989`, SvelteKit/Vite `:5473`.
- **URLs:** sayagi pages `/`, admin `/panel` (+ CMS `/panel/cms`), JSON API `/api/*`, CMS REST API `/api/v1/*`, SPA `/spa/` (history routes `/spa/login`, `/spa/dashboard`; legacy `#!/...` links redirect client-side), probes `/health` + `/health/ready`, status page `/status`.
- **Package manager:** Composer (backend), npm (frontend). Node 22+.
- **Canonical docs:** [README.md](./README.md) (usage guide, Indonesian), [docs/FEATURES.md](./docs/FEATURES.md) (feature specification, Indonesian), [ARCHITECTURE.md](./ARCHITECTURE.md) (architecture, Indonesian).

Do not introduce a second backend framework, a second auth system, a template engine, a second
client router, or a CSS framework other than daisyUI + Tailwind.

### Feature surfaces (not fixed roles)

The boilerplate ships three feature surfaces. They can be used independently or together, and they are
not pre-assigned to a role or device:

| Surface | Capability | Location | URL | Default auth |
|---|---|---|---|---|
| **Sayagi panel** | Backoffice: CRUD, datatable, headless CMS (schema builder + REST API), menu, privileges, settings, Redis, email | `vendor/yllumi/sayagi`, plugin admin controllers in `plugin/*/app/controller/admin/` | `/panel`, plugin routes such as `/app/<feature>` | Session + Phpass |
| **Sayagi pages** | PHP/SSR pages: public pages, landing, dashboard, forms, reports, desktop UI | `app/pages/` or `plugin/*/app/` | any path (`/`, `/dashboard`, `/todo`) | As needed (panel session or public) |
| **Svelte** | Installable SPA/PWA with an offline shell, SvelteKit (adapter-static, `ssr = false`) + daisyUI + Tailwind | `frontend/` → `public/spa/` | `/spa/` | As needed (JWT or public) |

At project kickoff, **ask the user which surfaces the project will use** before placing features:
sayagi panel, sayagi pages, Svelte, or a combination. The shipped Svelte frontend uses SvelteKit +
daisyUI + Tailwind; do not infer the allocation from the surface name. If a project needs a different
UI stack, treat it as a deliberate architectural change and update this file and the docs.

Place features accordingly:

- **New features**: create an app plugin in `plugin/<name>/` first (see `plugin/todo/`), then add only
  the routes/controllers/views for the surfaces the project selected.
- Use `#[RequirePrivilege]` / `Authorization::requirePrivilege()` for privileged features on any
  surface, including the Svelte client's API.
- Do not duplicate a feature across surfaces without a stated reason (e.g. a compact mobile variant).
- Never expose management endpoints without authorization just because the panel and SPA share the
  users table.

---

## 2. Commands

| Task | Command |
|---|---|
| Full setup (env, secrets, npm, migrate, admin) | `composer setup` |
| Run Webman + SvelteKit dev server together | `composer dev` |
| Webman only | `composer serve` |
| Build SvelteKit SPA to `public/spa/` | `composer build` |
| SvelteKit dev server only | `npm --prefix frontend run dev` |
| SvelteKit production build only | `npm --prefix frontend run build` |
| Migrate sayagi + plugins | `composer migrate` |
| Migrate sayagi only (incl. CMS tables) | `php webman migrate sayagi` |
| Sayagi DB install + first admin | `php webman sayagi:install-admin` |
| Publish sayagi starter pages | `php webman sayagi:publish-template [basic\|mobile]` |
| Seed sayagi roles | `composer seed` |
| Migrate app tables | `composer migrate:app` |
| Seed app tables | `composer seed:app` |
| Create panel user | `composer admin` |
| All tests | `composer test` |
| PHP tests | `composer test:php` |
| Frontend tests | `composer test:js` |
| Lint | `composer lint` |
| Auto-fix | `composer fix` |
| Pint + PHPStan + svelte-check | `composer check` |
| PHPStan only | `composer stan` |
| Regenerate error catalog | `composer errors:generate` |
| Verify error catalog | `composer errors:check` |
| Prune sessions/audit (retention) | `composer prune` |
| Dependency audit | `composer security:audit` |
| Maintenance mode | `php webman maintenance:on|off|status` |
| Backup / restore drill | `scripts/backup.sh`, `scripts/verify-backup.sh` |
| Create app migration | `php webman make:migration CreateXTable` |
| Create validation rule set | `php webman make:validator XValidator` |
| Create queue consumer | `php webman redis-queue:consumer MyJob` |
| Push a demo queue job | `php webman queue:demo "Halo"` |
| Queue counters | `php webman queue:stats demo` |
| List routes | `php webman route:list` |
| Docker dev stack | `cp .env.docker.example .env.docker && docker compose up -d --build` |

Always run the smallest relevant verification after a change, then the full gate before declaring done.

---

## 3. Repository map

```text
app/command/                 console commands: error:catalog, maintenance:*, app:prune
app/controller/Api/          JSON endpoints (Auth, Me, Health, Features, Audit, OpenAPI)
app/exception/ValidationException.php  webman/validation -> SBZ-VALIDATION-001
app/queue/redis/             redis-queue consumers (DemoJob)
app/controller/              HealthController (/health, /health/ready), StatusController (/status), SpaController (/spa/*)
app/exception/Handler.php    JSON errors for /api/* + friendly HTML error page
app/middleware/              Trace, CORS, Maintenance, API 404, JWT auth, asset 404 guard
app/pages/                   sayagi pages: home, dashboard, todo, notfound (sayagi PageRouter)
app/service/                 JwtService, TokenService, AuditLogger, RateLimiter
app/support/                 ErrorCode, ApiResponse, TraceContext, AppLog, Authorization, Encrypter, Queue
app/validation/              reusable webman/validation rule sets (AuthValidator)
app/view/                    standalone error/status templates (no DB)
config/                      Webman config; route.php owns /health, /status, /api and /spa
config/features.php          feature flags
config/ops.php               support contacts, maintenance, error webhook, retention
config/security.php          login limits, superadmin role
config/plugin/webman/redis-queue/  queue connection, consumer process, JSON log
config/plugin/webman/validation/  validation exception; middleware registered in config/middleware.php
config/plugin/panel/         sayagi menu/privileges/settings (user-editable)
config/plugin/yllumi/sayagi/ published sayagi config incl. tables + CMS (user-editable, overwritten by sayagi:update)
database/migrations/         app-level Phinx migrations (audit_logs, jwt_sessions)
docs/                        FEATURES, ERROR_CODES, OPERATIONS, DATA_MIGRATION, modules/, openapi.json
.github/agents/              VS Code Copilot workspace agents (Orchestrator, Builder, Reviewer)
frontend/src/                SvelteKit app (app.html, app.css, hooks, routes, lib)
frontend/src/routes/         SvelteKit file-based routes (+layout.svelte, +page.svelte, +error.svelte)
frontend/static/             PWA manifest, service worker, icons copied to public/spa/
frontend/tests/              Vitest
plugin/todo/                 sample feature plugin (admin + API + migration + view)
public/spa/                  generated SPA build (gitignored)
public/panel_theme|page_theme/ generated sayagi assets (gitignored)
scripts/                     backup.sh, restore.sh, verify-backup.sh, healthcheck.sh
support/                     Env, Setup, Dev, Request, bootstrap
tests/                       PHPUnit unit + feature
```

Where to put things:

- New feature → `plugin/<name>/` (see `plugin/todo/`); add only the surface routes the project selected.
- New JSON endpoint → `plugin/<name>/app/controller/api/` or `app/controller/Api/` + `config/route.php`.
- New Svelte page/flow → `frontend/src/routes/<path>/+page.svelte`; add navigation in `frontend/src/routes/+layout.svelte` and use `resolve()` for links.
- New sayagi page → `app/pages/{slug}/PageController.php` + `template.php` + layout in `app/pages/_layouts/index.php`, or a plugin view/controller.
- New panel feature → sayagi panel controller/view override, gated by `#[RequirePrivilege]`, or a plugin admin controller extending `AdminController`.
- New table → `php webman make:migration` (writes to `database/migrations/`) + `composer migrate:app`.
- New validation rule set → `app/validation/` via `php webman make:validator <Name>Validator`.
- New queue consumer → `app/queue/redis/` via `php webman redis-queue:consumer <Name>`; enqueue with `app\support\Queue::push()`.
- New user-facing error → `app/support/ErrorCode.php` + `php webman error:catalog`.
- New sensitive action → `AuditLogger::record()` in `app/service/AuditLogger.php`.
- New operational doc/runbook → `docs/` (see `docs/OPERATIONS.md` and `docs/DATA_MIGRATION.md`).
- New panel menu/privilege → `config/plugin/panel/menu.yml` / `privileges.yml`.
- Sayagi view override → `app/view/overrides/yllumi/sayagi/<same-path>.php`.

---

## 4. Non-negotiable rules

### Never edit or commit generated/vendor files

- `vendor/**` — installed by Composer.
- `public/panel_theme/**` and `public/page_theme/**` — published by the sayagi plugin.
- `public/spa/**` — generated by SvelteKit/adapter-static (`composer build`).
- `runtime/**` — logs, sessions, cache.
- `.env`, `.env.docker` — secrets; only `.env.example` / `.env.docker.example` are committed.

`public/panel_theme/**` and `public/page_theme/**` are entirely generated; do not commit anything there.

### Stack constraints

- PHP floor is **8.2**. Do not use PHP 8.3/8.4-only syntax, and do not remove `config.platform.php = 8.2.0` from `composer.json`.
- Do **not** add Blade, Twig, ThinkPHP template, or any template engine. Use **`webman/validation`** (illuminate/validation) for server-side validation; do not hand-roll a parallel validator or add another validation package.
- Keep locale `id` (`config/translation.php`) and timezone `Asia/Jakarta` (`config/app.php`).
- MySQL/MariaDB only. Do not switch the migrations to SQLite.
- Do not rename the SPA base from `/spa/`. `/app/*` is reserved by Webman for app-plugin assets.
- The Svelte frontend is **SvelteKit 2 + Svelte 5**, built with `@sveltejs/adapter-static` in SPA mode:
  `ssr = false`, `prerender = false`, `fallback: 'index.html'`, and `paths.base = '/spa'` in production.
  Do not switch to `adapter-node`, enable SSR, or add a second client router.
- Styling is **Tailwind CSS 4 + daisyUI 5** (`@tailwindcss/vite`, `@plugin 'daisyui'` in `src/app.css`).
  Do not add Bootstrap, Material UI, Framework7, or another CSS framework.
- Use Svelte 5 runes (`$state`, `$derived`, `$effect`) in `.svelte.ts` modules and components. Do not add Svelte 4-era patterns to new code.
- Use SvelteKit file-based routing. `src/routes/+layout.svelte` is the shell; `src/routes/+layout.ts` sets `ssr = false` and `prerender = false`. Do not add `+page.server.ts`, `+layout.server.ts`, or other server-only modules.
- Use `resolve()` from `$app/paths` for internal links and `goto()`, and `page` from `$app/state` for the current URL. Do not hardcode `/spa/` in components.
- External PHP destinations (`/panel`, `/dashboard`, `/status`) must use `rel="external"` and `data-sveltekit-reload` so SvelteKit does not intercept them.
- Keep the SPA installable as a PWA. `frontend/static/manifest.json` and `frontend/static/sw.js` are part of the deliverable; do not break their relative paths or the `/spa/` scope. The root layout calls `registerServiceWorker(BASE_PATH)`.
- Do not precache `/api/*` in the service worker. Authenticated responses must stay out of the cache.
- Keep the manifest extension `.json`; Workerman's MIME map has no `webmanifest` entry.
- `src/hooks.client.ts` redirects legacy Framework7 hash links (`/spa/#!/dashboard/`) to SvelteKit history routes. Keep that redirect working when the base path changes.
- `config/route.php` delegates `/spa/` and `/spa/{path}` to `app\controller\SpaController`, which serves the static shell. Do not turn this back into a hash redirect.

### Recommended optional packages

[docs/RECOMMENDED_PACKAGES.md](./docs/RECOMMENDED_PACKAGES.md) lists packages considered for future development: `webman/cache`, `webman/limiter`, `symfony/translation`, `webman/captcha`, `webman/event`, and `workerman/crontab`. They are intentionally **not** in `composer.json` `require`; some are only transitive dependencies of sayagi/Carbon.

- Do not add them without a concrete feature that needs them.
- If added, keep PHP 8.2 compatibility: `symfony/translation:^7.4` (v8 requires PHP 8.4+; v8.2 requires >= 8.4.1), and do not change `config.platform.php`.
- Prefer Redis-backed drivers for cross-process features (`webman/limiter`), and use `webman/redis-queue` for durable/background work instead of events or crontab.
- Update README/ARCHITECTURE/docs, map new exceptions to `ErrorCode`, and run the full gate.

### API rules

- Every JSON response goes through `app\support\ApiResponse`. Success uses `success()`; errors must use `fail(ErrorCode::...)` so `code`, HTTP status, log level, and docs stay in sync. Never write a user-facing error message by hand.
- Every user-facing error needs a case in `app/support/ErrorCode.php`. Run `php webman error:catalog` after adding one and commit the generated docs/TS.
- Do not expose internal messages, stack traces, SQL, or query parameters to clients. `APP_DEBUG=false` must only show `SBZ-SYS-001` + `trace_id`; details go to the log.
- `BusinessException` messages are logged but not returned. For a user-safe business message, pass it explicitly to `ApiResponse::fail()` and add/choose the appropriate `ErrorCode`.
- Protected endpoints must be inside the `/api` route group with `ApiAuthMiddleware`, or explicitly use the middleware (including routes declared in `plugin/<name>/config/route.php`).
- The sayagi CMS API lives at `/api/v1/*` and uses `CmsApiMiddleware` + per-client API keys. Unknown `/api/*` paths are handled by `ApiNotFoundMiddleware`; do not add a catch-all `/api/{path}` route because it would shadow plugin/CMS routes.
- Never expose `password`, `token`, `otp`, `session_id`, `cdn_token`, or raw DB rows containing them. Use `UserPresenter` or an explicit whitelist.
- Validate input on the server with `webman/validation`: reusable rule sets in `app/validation/` (see `AuthValidator`), or `#[Validate]`/`#[Param]` attributes. For the API contract return `422` with `SBZ-VALIDATION-001` and per-field `errors` (use `fails()` + `errors()->toArray()`; attribute validation only exposes the first message). Return `401` for auth, `403` for inactive/forbidden, `404` for missing resources, `429` for rate limits, `503` for unavailable dependencies.
- Privileged endpoints must call `Authorization::requirePrivilege($request->user, 'feature.action')`; superadmin is the documented `SUPER_ROLE_ID` role and must be audited.
- Protect brute-forceable endpoints with `RateLimiter` (see login) and return `Retry-After`.
- Login failures must be generic (`Username/email atau password salah.`) to avoid user enumeration.
- Keep JWT claims stable: `sub`, `name`, `username`, `email`, `role_id`. Do not put secrets or privileges in the token.
- Do not weaken `JwtService` secret validation (minimum 32 characters).
- CORS is allowlist-based via `CORS_ALLOWED_ORIGINS`. Do not change it to `*` by default, and do not add `Access-Control-Allow-Credentials: true` with a wildcard origin.
- The CMS API has its own CORS setting (`config/plugin/yllumi/sayagi/app.php` → `cms.cors_origin`, vendor default `*`). Restrict it to trusted origins in production.

### Database rules

- Always use `panelTable('users'|'user_profile'|'roles'|'role_privileges'|'cms_collections'|'cms_fields'|'cms_api_keys')` for sayagi tables. Never hardcode `mein_*`.
- Manage CMS schema through `/panel/cms` (Schema Builder). Do not hand-edit `cms_*` tables; the CMS migration is applied with `php webman migrate sayagi`.
- Sayagi migrations: `php webman migrate -a`. App migrations: `composer migrate:app`.
- Keep `audit_logs` and `jwt_sessions` migrations reversible; they are app tables created by `composer migrate:app`.
- Migrations must be reversible where practical (`up()` + `down()`).
- Do not edit an already-applied migration in production. Add a new one.
- Prefer parameterized query-builder calls (`Db::table(...)->where(...)`) over raw SQL. If raw SQL is needed, bind values.

### Security rules

- Never commit secrets, tokens, passwords, or `.env` contents.
- Keep `APP_DEBUG=false` examples for production in docs; do not hardcode production credentials.
- Do not disable CSRF/session protections in the sayagi panel.
- Do not bypass `RateLimiter` on login or remove the generic login failure message.
- Do not store tokens, passwords, or raw request bodies in `audit_logs` metadata.
- Sensitive actions (login, logout, permission/data changes, deletions) must call `AuditLogger::record()`.
- Encrypt PII at rest with `app\support\Encrypter`; use `blindIndex()` for lookups.
- Do not add permissive CORS or `X-Frame-Options` removal.
- If you add file uploads, validate MIME and size, re-encode images, and store under `public/uploads/`.
- Do not run `php webman sayagi:update` automatically; it overwrites sayagi config and settings.

---

## 5. Backend conventions

- Controllers in `app/controller/Api/` are `final class`, no suffix beyond `Controller`.
- Read input with `RequestInput::all($request)` (handles form + JSON) and validate with `webman/validation` (`app\validation\*Validator` or attributes).
- Enqueue background work with `app\support\Queue::push($queue, $payload, $delay)` (synchronous, returns bool). Use `pushAsync()` only for non-critical, high-throughput jobs.
- Queue jobs must be idempotent and must not contain passwords, tokens, or raw PII. Send IDs and re-read from the database.
- Queue consumers implement `Webman\RedisQueue\Consumer`, set `$queue`/`$connection`, and live in `app/queue/redis/`. Log with `AppLog`; failures are retried by the package before landing in the failed queue.
- Use `support\Db` for queries; `support\Request` gives `$request->user` and `$request->jwt` after `ApiAuthMiddleware`.
- Put reusable logic in `app/service/` or `app/support/`, not in route closures.
- Keep controllers thin: validate → rate limit → authorize → query → audit → return `ApiResponse`.
- Route definitions live in `config/route.php` or `plugin/<name>/config/route.php`. Explicit routes win over sayagi's `Route::fallback`.
- The API error handler is `app\exception\Handler`; it returns JSON for `/api/*` and a friendly HTML page (with `SBZ-*` + trace id) otherwise.
- Keep both `''` and `'@'` entries in `config/exception.php`. The `'@'` entry makes plugins without their own exception config fall back to `app\exception\Handler` instead of Workerman's HTML error output.
- Middleware order matters: `TraceMiddleware` → `CorsMiddleware` → `MaintenanceMiddleware` → `ApiNotFoundMiddleware` → `AssetNotFoundMiddleware`.
- `AssetNotFoundMiddleware` must stay registered. It prevents the sayagi fallback from returning an HTML page with status 200 for missing `.js`/`.css` files.
- `ApiNotFoundMiddleware` must stay registered before `AssetNotFoundMiddleware`. It returns JSON `404`/`405` for unknown `/api/*` paths instead of sayagi's HTML page fallback.
- `CorsMiddleware` must stay registered before the asset guard. It only acts on `/api/*`.
- Log with `AppLog::event($level, 'event.name', $context)`; never log secrets or raw bodies. `trace_id` is injected automatically.
- Use `support\Env` in config files; it reads values loaded by phpdotenv.
- Code style: `php vendor/bin/pint`; static analysis: `php vendor/bin/phpstan analyse` (level 5). Do not reformat vendor-published files unnecessarily.

---

## 6. Frontend conventions

- `frontend/src/routes/+layout.svelte` owns the shell and navigation; pages are `+page.svelte` files. `src/routes/+layout.ts` sets `ssr = false` and `prerender = false`.
- `frontend/src/lib/api.ts` is the only HTTP client. Use `api.get/post/put/patch/delete`; do not call `fetch` directly in routes. `ApiError` exposes `status`, `code`, `traceId`, and field `errors`.
- `frontend/src/lib/auth.svelte.ts` owns auth state. Use `auth.login`, `auth.refresh`, `auth.refreshSession`, `auth.restore`, `auth.logout`, `auth.can(privilege)`; `auth.lastError` is an `ErrorDisplay`.
- `frontend/src/lib/errors.ts` is the only place that maps error codes to user-facing text. Use `describeError(error)` in UI.
- `frontend/src/lib/error-catalog.generated.ts` is generated by `php webman error:catalog`; never edit it manually.
- `frontend/src/lib/storage.ts` is the only module that touches `localStorage`.
- `frontend/src/lib/pwa.ts` is the only module that registers the service worker (production only).
- `frontend/src/lib/components/StateBlock.svelte` is the shared loading/empty/error view. Use it so every module shows the error code and trace id consistently.
- Navigate with SvelteKit: `resolve()` from `$app/paths` for `href` values and `goto()` from `$app/navigation` for programmatic navigation. Read the current route from `$app/state` (`page.url.pathname`).
- Do not use `window.location` for in-app navigation unless the destination is an external PHP page. The only intentional use is the legacy hash redirect in `src/hooks.client.ts`.
- External destinations (PHP pages such as `/dashboard` and `/panel`) must use `rel="external"` and `data-sveltekit-reload`; SvelteKit otherwise intercepts same-origin links.
- Protected pages must handle the unauthenticated state: redirect to `resolve('/login')` and avoid rendering stale data.
- Use TypeScript. Do not use `any` for API payloads; add types to `src/lib/types.ts`.
- Use daisyUI component classes on top of Tailwind utilities. Do not import Bootstrap, Material UI, Framework7, or another CSS framework.
- Accessibility: label inputs, keep buttons `type="button"` unless submitting a form, and preserve keyboard navigation.
- Tests: add Vitest coverage for pure logic (API wrapper, errors, storage, helpers). Do not test framework internals.
- Run `npm --prefix frontend run check`, `lint`, `format:check`, and `build` after frontend changes.

Svelte 5 notes:

- Use `$state` for mutable component state, `$derived` for computed values, `$effect` sparingly.
- Runes only work in `.svelte` and `.svelte.ts`/`.svelte.js` files.
- Do not mix legacy `$:` reactive statements with runes in new code.

SvelteKit notes:

- `svelte.config.js` configures `@sveltejs/adapter-static` with `pages` and `assets` set to `../public/spa`, `fallback: 'index.html'`, and `paths.base = '/spa'` for production (empty in dev).
- Every route is client-rendered. Do not add server-only modules (`+page.server.ts`, `+layout.server.ts`, `+hooks.server.ts`) or `adapter-node`.
- `%sveltekit.body%` and `%sveltekit.head%` live in `src/app.html`; static PWA files live in `frontend/static/` and are copied to `public/spa/` by the adapter.
- `adapter-static` writes the fallback shell to `public/spa/index.html`; `app\controller\SpaController` serves it for deep links such as `/spa/dashboard`.
- Use `resolve()` rather than string concatenation. The base path is `''` in dev and `/spa` in production.
- The root layout restores auth once and registers the service worker; do not duplicate that work in each page.

---

## 7. Recipes

### Add a public API endpoint

```php
// app/controller/Api/ProductController.php
namespace app\controller\Api;

use app\support\ApiResponse;
use app\support\ErrorCode;
use app\support\Authorization;
use support\Db;
use support\Request;

final class ProductController
{
    public function index(Request $request)
    {
        $denied = Authorization::requirePrivilege($request->user, 'product.read');

        if ($denied !== null) {
            return $denied;
        }

        try {
            $products = Db::table('products')->get();
        } catch (\Throwable) {
            return ApiResponse::fail(ErrorCode::DatabaseUnavailable);
        }

        return ApiResponse::success($products);
    }
}
```

```php
// config/route.php
Route::get('/api/products', [ProductController::class, 'index']);
```

### Add a protected endpoint

Add it inside the existing group in `config/route.php`:

```php
Route::group('/api', function () {
    Route::get('/auth/me', [MeController::class, 'show']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/products', [ProductController::class, 'index']); // protected
})->middleware([ApiAuthMiddleware::class]);
```

### Decide the surface first

At project kickoff, ask which surfaces are in use. Then map each feature to one or more chosen
surfaces:

| Need | Available surface (if selected) | Where |
|---|---|---|
| Simple collection/CRUD with API | Sayagi panel CMS | `/panel/cms` schema builder → `/api/v1/{slug}` |
| Backoffice/CRUD/datatable | Sayagi panel | Plugin admin controller + `#[RequirePrivilege]` |
| Public page, form, report, desktop UI | Sayagi page | `app/pages/{slug}/` or plugin view/controller |
| SPA/offline/interactive flow | SvelteKit app | `frontend/src/routes/` (SvelteKit history router + daisyUI) |
| Data for Svelte or other clients | JSON API | `plugin/<name>/app/controller/api/` or `app/controller/Api/` |

### Add a feature plugin (recommended)

Start every new feature as `plugin/<name>/`; copy the structure of `plugin/todo/`.

```text
plugin/<name>/
├── config/app.php           # enable + version
├── config/route.php         # register only the surfaces the project selected
├── config/middleware.php    # keep empty when the plugin also exposes public routes
├── app/controller/admin/    # extends Yllumi\Sayagi\app\controller\AdminController
├── app/controller/api/      # JSON controller
├── app/model/
├── app/service/             # shared business logic
├── app/view/admin/<name>/   # panel view
└── database/migrations/     # Phinx migration
```

1. Create the plugin skeleton and the shared service/model code.
2. Register routes in `plugin/<name>/config/route.php` (e.g. `/app/<name>` for panel, `/api/<name>`
   for JSON).
3. Run `php webman migrate <name>` or `composer migrate`.
4. Gate panel/API actions with `#[RequirePrivilege]` / `Authorization::requirePrivilege()`.
5. If the feature also uses sayagi pages, add `app/pages/<name>/` consuming the plugin API/service.
   If it uses Svelte, add `frontend/src/routes/` and call the API through `src/lib/api.ts`.
6. Verify with `php webman route:list` and the real surface route.

Reference implementation: `plugin/todo/` plus `app/pages/todo/`.

### Add a SvelteKit page (daisyUI)

Create `frontend/src/routes/products/+page.svelte`:

```svelte
<script lang="ts">
  import { resolve } from '$app/paths'

  let products = $state<{ id: number; name: string }[]>([])
</script>

<svelte:head>
  <title>Produk</title>
</svelte:head>

<div class="space-y-4">
  <h1 class="text-2xl font-bold">Produk</h1>
  <div class="card bg-base-100 shadow">
    <div class="card-body">
      {#each products as product (product.id)}
        <div class="flex items-center justify-between">
          <span>{product.name}</span>
          <a class="btn btn-primary btn-sm" href={resolve('/products')}>Detail</a>
        </div>
      {/each}
    </div>
  </div>
</div>
```

Add navigation in `frontend/src/routes/+layout.svelte` with the same `resolve()` call:

```svelte
<a class={navClass(resolve('/products'))} href={resolve('/products')}>Produk</a>
```

Call APIs through `src/lib/api.ts`; navigate programmatically with `goto(resolve('/products'))`.
The root `+layout.ts` already sets `ssr = false` and `prerender = false`; only add a nested
`+layout.ts` if that subtree needs different options. Do not add a second router or Framework7.
The route becomes available at `/spa/products` in production and `/products` in dev.

### Add an app migration

```bash
php webman make:migration CreateProductsTable
# edit database/migrations/*_create_products_table.php
composer migrate:app
```

### Add a panel privilege

1. Add `product.read` / `product.write` to `config/plugin/panel/privileges.yml`.
2. Use `#[RequirePrivilege('product.read')]` on a sayagi panel controller.
3. For API endpoints, call `Authorization::requirePrivilege($request->user, 'product.read')`; superadmin (`SUPER_ROLE_ID`) is allowed implicitly and must be audited.

### Add a sayagi page

Create `app/pages/products/PageController.php` extending `app\pages\BaseController`, add `template.php`, and optionally `getData(Request $request)` to populate `$this->data`. The page may be public, use the panel session, or call a plugin API/service depending on the selected surfaces.

`/dashboard` is the reference implementation for a session-backed page: it reads `session('user')` (set by the panel login) so a user signed in at `/panel` is recognised without a second login. `/todo` shows a page that consumes a plugin API. Reuse the pattern that fits the feature, or add an explicit guard if the page diverges from panel auth.

### Override a sayagi view

Copy the vendor view to `app/view/overrides/yllumi/sayagi/<same path>.php`. Sayagi resolves the override before the vendor view.

---

## 8. Verification checklist

Before declaring a task complete:

- [ ] `php vendor/bin/pint --test` passes.
- [ ] `php vendor/bin/phpstan analyse --no-progress --memory-limit=1G` passes.
- [ ] `php vendor/bin/phpunit` passes (feature tests may skip if no server is running; start one if you changed API behaviour).
- [ ] `php webman error:catalog --check` passes (run `error:catalog` first when adding/changing codes).
- [ ] `POST /api/auth/login` with `{}` returns `422`, `SBZ-VALIDATION-001`, and `errors.username` + `errors.password`.
- [ ] `php webman queue:demo "test"` succeeds and, with Webman running, `queue.demo.consumed` appears in the structured log.
- [ ] `php webman queue:stats` reports waiting/delayed/failed counters; `/health/ready` includes a `queue` check.
- [ ] An attribute-validated endpoint (`#[Validate]`) returns `422` + `SBZ-VALIDATION-001` (first message only).
- [ ] `composer migrate:app` applies new app migrations locally (audit_logs, jwt_sessions).
- [ ] `php webman migrate sayagi` applies the CMS migrations and `php webman route:list` lists `/api/v1/*` without a `BadRouteException`.
- [ ] `curl http://127.0.0.1:8989/api/v1/openapi.json` returns a JSON OpenAPI document.
- [ ] `/panel/cms` loads for a superadmin, and `/panel/cms/apikey` can issue a key.
- [ ] `npm --prefix frontend run check` passes.
- [ ] `npm --prefix frontend run lint` passes.
- [ ] `npm --prefix frontend run format:check` passes.
- [ ] `npm --prefix frontend run test` passes.
- [ ] `/spa/dashboard` loads the dashboard page on a fresh page load (SvelteKit deep link).
- [ ] A legacy `/spa/#!/dashboard/` URL redirects to `/spa/dashboard` (client hook).
- [ ] Navigating between pages uses the SvelteKit client router and does not trigger a full reload.
- [ ] `curl -i http://127.0.0.1:8989/spa/dashboard` returns `200` with the SvelteKit shell, and `curl -i http://127.0.0.1:8989/spa/missing.js` returns `404`.
- [ ] `composer build` succeeds if frontend code changed.
- [ ] `curl http://127.0.0.1:8989/health/ready` returns `status: ok` (or a documented degraded reason).
- [ ] `curl http://127.0.0.1:8989/api/health?deep=1` returns a health payload.
- [ ] `curl -i http://127.0.0.1:8989/api/auth/me` returns `401`, `SBZ-AUTH-004`, and `X-Request-Id`.
- [ ] `curl -i http://127.0.0.1:8989/api/unknown` returns JSON `404` + `SBZ-API-001` (not sayagi's HTML page).
- [ ] Panel `/panel` loads without new JS errors (open DevTools console).
- [ ] `/dashboard` renders logged-out and logged-in states correctly.
- [ ] `/spa/` loads, registers the service worker in a production build, and `manifest.json` is served as JSON.
- [ ] No secret or vendor file was added to git. Generated error catalog **is** committed (intentional).

For Docker changes, also run:

```bash
cp .env.docker.example .env.docker
docker compose config
docker compose up -d --build
curl http://127.0.0.1:8989/api/health?deep=1
docker compose down -v
```

---

## 9. Known gotchas

1. **`/app/*` is reserved by Webman** for app-plugin public files. Never mount the SPA there.
2. **Sayagi's PageRouter fallback returns HTML with status 200** for unknown paths. `AssetNotFoundMiddleware` turns missing file-like requests into 404. Keep it.
3. **Sayagi 0.7 CMS routes.** `composer update` does not republish `config/plugin/yllumi/sayagi/route.php`; merge the CMS block and run `php webman migrate sayagi`. Keep `ApiNotFoundMiddleware` registered and do not add a catch-all `/api/{path}` route, which would shadow plugin/CMS routes and throw `BadRouteException`.
4. **`sayagi:update` overwrites config.** It force-copies `config/plugin/yllumi/sayagi/*.php` and `config/plugin/panel/settings/*.yml`. Back up customizations first.
5. **phpdotenv in Webman is mutable.** Values in `.env` override container environment variables. That is why Docker uses a separate `.env.docker` mounted at `/app/.env` instead of `environment:` overrides.
6. **Redis requires the PHP `redis` extension** (`ext-redis`). Without it, `support\Redis` fails with `Class "Redis" not found`.
7. **SvelteKit history routes need a server fallback.** `/spa/dashboard` is not a real file; `app\controller\SpaController` returns `public/spa/index.html` for non-file paths under `/spa/*`. `AssetNotFoundMiddleware` still returns 404 for missing file-like paths. Do not revert this to a hash redirect.
8. **Two auth systems.** Panel = session cookie; API = JWT. They share the same users table but not sessions. Do not try to read the panel session from the SPA.
9. **JWT revocation is table-based.** Logout/rotation/logout-all revoke rows in `jwt_sessions`. Tokens without a tracked row remain valid (pre-migration rollout); rotate `JWT_SECRET` to invalidate everything.
10. **Redis New Key modal (sayagi 0.7.2)** has an upstream Alpine escaping bug. Do not mistake it for a regression in this project; fix by overriding `app/view/overrides/yllumi/sayagi/redis/index.php` if needed.
11. **Error catalog is generated.** Do not edit `docs/ERROR_CODES.md` or `frontend/src/lib/error-catalog.generated.ts`; change `app/support/ErrorCode.php` and run `php webman error:catalog`.
12. **Two maintenance switches.** `MAINTENANCE_MODE=true` (env) and `runtime/maintenance.json` (`maintenance:on`). `maintenance:off` only removes the file.
13. **`jwt_sessions` and `audit_logs` need `composer migrate:app`.** Without them the app still works (fail-open) but revocation/audit is inactive.
14. **Validation middleware must run after Trace/CORS.** The plugin's `'@'` middleware key runs outermost; `config/plugin/webman/validation/middleware.php` is intentionally empty and `Webman\Validation\Middleware` is registered last in `config/middleware.php`. Do not re-register it in the plugin config.
15. **Attribute validation exposes only the first error.** `support\validation\ValidationException` is constructed with a single message. Use manual `fails()`/`errors()->toArray()` (as in `AuthController::login`) when the client needs per-field errors.
16. **`trace_id` is static per worker process.** Fine for standard Workerman; move to `support\Context` if coroutines/parallel requests are introduced.
17. **JSON logs by default.** `runtime/logs/webman-*.log` is JSON lines; set `LOG_JSON=false` for local readability.
18. **Queue consumers run with Webman.** `php start.php start` / `composer dev` / the Docker entrypoint start `redis_consumer`; `queue:demo` only produces. On Windows run `php windows.php`.
19. **`Queue::pushAsync()` is fire-and-forget.** It uses `Client::send()` and may lose messages on process restart; use `Queue::push()` for important jobs.
20. **Failed queue is global.** `{redis-queue}-failed` (prefixed) holds failures from every queue; fix the job before re-queuing manually.
21. **Rate limiting fails open.** If the cache backend is down, login attempts are allowed and a warning is logged; monitor `rate_limiter.cache_failed`.
22. **`/dashboard` uses the panel session.** It reads `session('user')` set by `/panel/auth/login`. The SPA must never read that cookie; it uses JWT instead.
23. **PWA requires HTTPS** (except `localhost`). The service worker is registered only in production builds and only no-ops on failure.
24. **Manifest is `manifest.json`.** Workerman serves unknown extensions as `application/octet-stream`; `.webmanifest` would break installability.
25. **`ssr = false` is set in `src/routes/+layout.ts`.** Do not remove it or add server-only modules; without it adapter-static tries to prerender dynamic routes and the SPA contract breaks.
26. **Production base is `/spa`, dev base is empty.** Use `resolve()` from `$app/paths` (and `BASE_PATH` for the service worker); hardcoding `/spa/...` breaks dev, and hardcoding `/...` breaks production.
27. **SvelteKit intercepts same-origin links.** PHP pages (`/panel`, `/dashboard`, `/status`) need `rel="external"` + `data-sveltekit-reload`. Legacy `#!/` URLs are redirected in `src/hooks.client.ts`; keep that hook working when the base path changes.

---

## 10. Definition of done

A change is done when:

1. The behaviour works through the real entry point (HTTP endpoint, Svelte route, or panel page), not only in isolation.
2. Types, lint, format, tests, and build pass for the touched layer. Agree on a
   minimum coverage target per module for each project; the starter sets no
   universal threshold.
3. Docs are updated when the change affects commands, env vars, routing, auth, or deployment:
   - `README.md` for user-facing usage.
   - `ARCHITECTURE.md` for flows/decisions.
   - `AGENTS.md` for agent rules/recipes.
4. No generated/vendor file or secret is added to the repo.
5. The change is consistent with the existing patterns (envelope, ErrorCode, validation rule sets, presenter, token storage, SvelteKit + daisyUI stack, Pint).
6. A new feature lives in `plugin/<name>/` unless there is a stated reason to keep it in `app/`.

---

## 11. Documentation map

| File | Purpose | Language |
|---|---|---|
| `README.md` | User-facing usage guide: quick start, configuration, commands, deployment, troubleshooting | Indonesian |
| `docs/FEATURES.md` | Feature specification: surfaces, panel/CMS, sayagi pages, SvelteKit PWA, API | Indonesian |
| `ARCHITECTURE.md` | Architecture, flows, decisions, extension recipes, plugin guide (§13.13), known issues | Indonesian |
| `AGENTS.md` | AI agent rules, conventions, verification | English |
| `CHANGELOG.md` | Release notes | Indonesian |
| `docs/ERROR_CODES.md` | Generated error catalog (source of truth: `ErrorCode.php`) | Indonesian |
| `docs/OPERATIONS.md` | Environments, logging, backup/restore, incidents, maintenance | Indonesian |
| `docs/DATA_MIGRATION.md` | Data migration playbook + versioning policy | Indonesian |
| `docs/RECOMMENDED_PACKAGES.md` | Optional development packages not yet in `require` | Indonesian |
| `docs/modules/` | Per-module user guides and troubleshooting | Indonesian |
| `docs/openapi.json` | API contract (served at `/api/openapi.json`) | English |
| `CLAUDE.md` | Claude Code pointer to AGENTS.md | English |
| `.github/copilot-instructions.md` | GitHub Copilot pointer | English |
| `.github/agents/` | VS Code Copilot workspace agents: Orchestrator, Builder, Reviewer | English |
| `.cursor/rules/project.mdc` | Cursor rule pointer | English |
