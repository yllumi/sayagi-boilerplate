# CLAUDE.md

The canonical instructions for this repository live in [AGENTS.md](./AGENTS.md).
Read and follow them before making changes.

@AGENTS.md

## Quick reference

- Backend: Webman 2 + `yllumi/sayagi` 0.7 (panel + headless CMS; PHP >= 8.2, MySQL, Redis with `ext-redis`).
- Frontend: Svelte 5 + Vite + TypeScript PWA in `frontend/`. UI framework: Framework7 9 for mobile apps, or daisyUI + Tailwind without Framework7 for regular web apps.
- URLs: `/` (web home), `/dashboard` (web user dashboard), `/panel` (admin + CMS), `/api/*` (JWT), `/api/v1/*` (CMS API key), `/spa/` (Svelte PWA; hash `#!/` only with Framework7).
- Feature surfaces: sayagi panel (`/panel`), sayagi pages (`app/pages/`), and Svelte PWA (`/spa/`) are selectable at project kickoff; ask whether Svelte targets mobile (Framework7) or web (daisyUI), and do not assign fixed roles. Prefer new features as plugins in `plugin/<name>/` (sample: `plugin/todo/`).
- Commands: `composer dev`, `composer build`, `composer test`, `composer lint`.
- Never edit `vendor/`, `public/panel_theme/`, `public/page_theme/`, `public/spa/`, or commit `.env` files.
