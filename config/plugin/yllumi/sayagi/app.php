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
        'cms_collections' => 'mein_cms_collections',
        'cms_fields'      => 'mein_cms_fields',
        'cms_api_keys'    => 'mein_cms_api_keys',
    ],

    // Headless CMS (sayagi 0.7+)
    'cms' => [
        // Prefix tabel fisik untuk setiap collection, mis. cms_articles.
        'table_prefix' => 'cms_',
        // Prefix route REST API.
        'api_prefix'   => '/api/v1',
        // Origin yang diizinkan untuk CORS CMS. Batasi ke origin tepercaya di produksi.
        'cors_origin'  => '*',
        // Batas ukuran upload media CMS (byte).
        'upload_max_bytes' => 10 * 1024 * 1024,
    ],
];
