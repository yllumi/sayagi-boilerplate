# CLAUDE.md

The canonical instructions for this repository live in [AGENTS.md](./AGENTS.md).
Read and follow them before making changes.

@AGENTS.md

## Quick reference

- Backend: Webman 2 + `yllumi/sayagi` (PHP >= 8.2, MySQL, Redis with `ext-redis`).
- Frontend: Svelte 5 + Vite + TypeScript + Framework7 9 (mobile-first PWA) in `frontend/`.
- URLs: `/` (web home), `/dashboard` (web user dashboard), `/panel` (admin), `/api/*` (JWT), `/spa/#!/dashboard/` (Framework7 PWA).
- Feature allocation: `/panel` = administration, sayagi pages = web user dashboard, Svelte = mobile PWA. Do not mix them.
- Commands: `composer dev`, `composer build`, `composer test`, `composer lint`.
- Never edit `vendor/`, `public/panel_theme/`, `public/page_theme/`, `public/spa/`, or commit `.env` files.
