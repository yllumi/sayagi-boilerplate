<?php

declare(strict_types=1);

use support\Env;

/**
 * Operational settings: support channels, maintenance mode, error reporting.
 */
return [
    'support' => [
        'email' => Env::string('SUPPORT_EMAIL', ''),
        'url' => Env::string('SUPPORT_URL', ''),
        'status_url' => Env::string('STATUS_URL', '/status'),
        'terms_url' => Env::string('TERMS_URL', ''),
        'privacy_url' => Env::string('PRIVACY_URL', ''),
    ],

    'maintenance_allow_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', Env::string('MAINTENANCE_ALLOW_IPS', '')),
    ))),

    'error_webhook' => Env::string('OPS_ERROR_WEBHOOK', ''),

    'error_webhook_environments' => array_values(array_filter(array_map(
        'trim',
        explode(',', Env::string('OPS_ERROR_WEBHOOK_ENVIRONMENTS', 'staging,production')),
    ))),

    'health_disk_threshold' => Env::bool('HEALTH_DISK_THRESHOLD', true),

    // Retention for `php webman app:prune`.
    'audit_retention_days' => Env::int('AUDIT_RETENTION_DAYS', 180),
    'jwt_session_retention_days' => Env::int('JWT_SESSION_RETENTION_DAYS', 30),
];
