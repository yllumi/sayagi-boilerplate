<?php

namespace support;

/**
 * Project request object.
 *
 * Extra typed properties keep authenticated API data out of dynamic-property
 * territory (deprecated as of PHP 8.2).
 */
class Request extends \Webman\Http\Request
{
    public mixed $user = null;

    public array $jwt = [];
}
