# Copilot instructions

The canonical repository instructions are in [`AGENTS.md`](../AGENTS.md). Read that file before proposing or applying changes.

Minimum rules:

- Stack: Webman 2 + `yllumi/sayagi` backend, Svelte 5 + Vite + TypeScript + Framework7 9 frontend.
- Feature allocation: `/panel` = administration, `app/pages` = web user dashboard, `frontend/` = mobile PWA (served at `/spa/`).
- SPA base is `/spa/` with Framework7 hash routes (`#!/dashboard/`); `/app/*` is reserved by Webman for app plugins.
- `src/main.ts` must call `Framework7.use(Framework7Svelte)`; do not add Tailwind/daisyUI back.
- Keep the Svelte app installable: `frontend/public/manifest.json` + `frontend/public/sw.js`; never cache `/api/*`.
- API responses use `app\support\ApiResponse`; protected routes use `ApiAuthMiddleware`.
- Never hardcode `mein_*` tables; use `panelTable()`.
- Never edit `vendor/`, generated themes in `public/panel_theme` / `public/page_theme`, or the SPA build in `public/spa`.
- Keep PHP 8.2 compatibility and avoid template engines or `webman/validation`.
- Verify with `composer test`, `composer lint`, and `npm --prefix frontend run check`.
