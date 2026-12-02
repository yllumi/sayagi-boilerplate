<?php

return [
    '' => app\exception\Handler::class,
    // Fallback for app plugins that do not ship their own exception config.
    '@' => app\exception\Handler::class,
];
