import adapter from '@sveltejs/adapter-static'
import { vitePreprocess } from '@sveltejs/vite-plugin-svelte'

// The SPA is served from /spa/ by Webman in production. The dev server stays
// at the origin root so `npm run dev` keeps working at :5473/.
const dev = process.env.NODE_ENV === 'development'

/** @type {import('@sveltejs/kit').Config} */
const config = {
  preprocess: vitePreprocess(),
  kit: {
    adapter: adapter({
      pages: '../public/spa',
      assets: '../public/spa',
      fallback: 'index.html',
      precompress: false,
      strict: false,
    }),
    paths: {
      base: dev ? '' : '/spa',
    },
  },
}

export default config
