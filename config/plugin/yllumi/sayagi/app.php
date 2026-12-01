<?php

use support\Env;

return [
    'enable' => true,
    'controller_suffix' => 'Controller',
    'controller_reuse' => false,

    'site_title' => Env::string('APP_NAME', 'Sayagi Admin'),
    'enable_registration' => Env::bool('APP_ENABLE_REGISTRATION', false),

    // Nama tabel panel — ubah bila skema database memakai nama lain.
    'tables' => [
        'users'           => 'mein_users',
        'user_profile'    => 'mein_user_profile',
        'roles'           => 'mein_roles',
        'role_privileges' => 'mein_role_privileges',
    ],
];
