<?php

/**
 * Validation middleware is registered in config/middleware.php instead of here.
 *
 * The plugin's `'@'` middleware key is treated as global middleware and would
 * run *before* Trace/Cors, so validation errors would miss CORS headers and the
 * request log. Registering it after the app middleware keeps responses
 * consistent.
 */
return [];
