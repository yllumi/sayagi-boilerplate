<?php

declare(strict_types=1);

use support\Env;

return [
    // Documented superadmin role. Keep it aligned with the sayagi roles table.
    'super_role_id' => Env::int('SUPER_ROLE_ID', 1),

    'login' => [
        'max_attempts' => Env::int('LOGIN_MAX_ATTEMPTS', 5),
        'decay_seconds' => Env::int('LOGIN_DECAY_SECONDS', 900),
        'ip_max_attempts' => Env::int('LOGIN_IP_MAX_ATTEMPTS', 30),
    ],

    'api' => [
        'max_attempts' => Env::int('API_RATE_MAX_ATTEMPTS', 300),
        'decay_seconds' => Env::int('API_RATE_DECAY_SECONDS', 60),
    ],
];
