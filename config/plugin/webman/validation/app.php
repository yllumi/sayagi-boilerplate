<?php

use app\exception\ValidationException;

return [
    'enable' => true,
    // Every validation failure uses the SBZ-VALIDATION-001 API envelope.
    'exception' => ValidationException::class,
];
