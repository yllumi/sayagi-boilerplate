<?php

/**
 * Todo Plugin Middleware Configuration
 *
 * Intentionally empty: this plugin also exposes a public frontend and a public
 * API. Admin controllers inherit PanelAuthMiddleware from AdminController
 * (via the #[Middleware] attribute), so the panel stays protected without
 * blocking the public routes.
 */

return [];
