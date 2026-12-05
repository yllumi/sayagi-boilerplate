// The frontend is a client-only SPA served by Webman from /spa/.
// adapter-static writes a fallback shell, so no route is prerendered.
export const ssr = false
export const prerender = false
