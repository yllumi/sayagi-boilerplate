<?php

declare(strict_types=1);

use support\Env;

/**
 * Feature flags. Read them with app\support\Feature::enabled() on the backend
 * and GET /api/features on the frontend.
 */
return [
    'registration' => Env::bool('FEATURE_REGISTRATION', false),
    'audit_log' => Env::bool('FEATURE_AUDIT_LOG', true),
    'status_page' => Env::bool('FEATURE_STATUS_PAGE', true),
    'api_docs' => Env::bool('FEATURE_API_DOCS', true),
];
