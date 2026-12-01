<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

// Webman helpers (config(), base_path(), runtime_path(), ...) and sayagi helpers
// (panelTable(), rolePrivileges(), ...) are loaded at runtime by the framework.
require_once __DIR__ . '/vendor/workerman/webman-framework/src/support/helpers.php';
require_once __DIR__ . '/vendor/yllumi/sayagi/src/app/helper/common.php';
