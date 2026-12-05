import { mkdirSync, writeFileSync } from 'node:fs'

// adapter-static empties public/spa on every build; keep the tracked placeholder
// so a clean checkout and `git status` stay tidy.
mkdirSync('../public/spa', { recursive: true })
writeFileSync('../public/spa/.gitkeep', '')
