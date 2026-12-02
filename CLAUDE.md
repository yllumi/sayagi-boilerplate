# CLAUDE.md

The canonical instructions for this repository live in [AGENTS.md](./AGENTS.md).
Read and follow them before making changes.

@AGENTS.md

## Quick reference

- Backend: Webman 2 + `yllumi/sayagi` 0.7 (panel + headless CMS; PHP >= 8.2, MySQL, Redis with `ext-redis`).
- Frontend: Svelte 5 + Vite + TypeScript + Framework7 9 (mobile-first PWA) in `frontend/`.
- URLs: `/` (web home), `/dashboard` (web user dashboard), `/panel` (admin + CMS), `/api/*` (JWT), `/api/v1/*` (CMS API key), `/spa/#!/dashboard/` (Framework7 PWA).
- Feature surfaces: sayagi panel (`/panel`), sayagi pages (`app/pages/`), and Svelte PWA (`/spa/`) are selectable at project kickoff; do not assign fixed roles. Prefer new features as plugins in `plugin/<name>/` (sample: `plugin/todo/`).
- Commands: `composer dev`, `composer build`, `composer test`, `composer lint`.
- Never edit `vendor/`, `public/panel_theme/`, `public/page_theme/`, `public/spa/`, or commit `.env` files.
