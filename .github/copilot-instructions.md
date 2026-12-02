# Copilot instructions

The canonical repository instructions are in [`AGENTS.md`](../AGENTS.md). Read that file before proposing or applying changes.

Minimum rules:

- Stack: Webman 2 + `yllumi/sayagi` 0.7 (panel + headless CMS) backend, Svelte 5 + Vite + TypeScript + Framework7 9 frontend.
- Feature surfaces: `/panel` (sayagi panel), `app/pages/` (sayagi pages), and `frontend/` (Svelte PWA at `/spa/`) are provided as selectable surfaces. At project kickoff, ask which surfaces are used; do not infer roles from the surface name.
- Prefer new features as app plugins in `plugin/<name>/` (sample: `plugin/todo/`).
- SPA base is `/spa/` with Framework7 hash routes (`#!/dashboard/`); `/app/*` is reserved by Webman for app plugins.
- `src/main.ts` must call `Framework7.use(Framework7Svelte)`; do not add Tailwind/daisyUI back.
- Keep the Svelte app installable: `frontend/public/manifest.json` + `frontend/public/sw.js`; never cache `/api/*`.
- API responses use `app\support\ApiResponse`; protected routes use `ApiAuthMiddleware`. The sayagi CMS API (`/api/v1/*`) uses `CmsApiMiddleware`; unknown API paths are handled by `ApiNotFoundMiddleware` (no catch-all route that could shadow plugin routes).
- Never hardcode `mein_*` tables; use `panelTable()` (including `cms_collections`, `cms_fields`, `cms_api_keys`).
- Never edit `vendor/`, generated themes in `public/panel_theme` / `public/page_theme`, or the SPA build in `public/spa`.
- Keep PHP 8.2 compatibility, avoid template engines, and use `webman/validation` for server-side validation.
- Verify with `composer test`, `composer lint`, and `npm --prefix frontend run check`.
