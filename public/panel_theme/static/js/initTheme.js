/**
 * Shallow compatibility shim.
 *
 * yllumi/sayagi 0.6.6 references /panel_theme/static/js/initTheme.js from its
 * admin layout, but the published panel_theme does not ship that file. Keeping
 * an empty module here prevents the layout from executing an HTML 404 page as
 * JavaScript. Replace it if you add your own theme initializer.
 */
