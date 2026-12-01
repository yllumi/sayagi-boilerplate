<?php

namespace app\support;

use support\Request;

final class RequestInput
{
    /**
     * Read JSON bodies and regular form posts through one entry point.
     */
    public static function all(Request $request): array
    {
        $data = $request->post();

        if (is_array($data) && $data !== []) {
            return $data;
        }

        $raw = trim((string) $request->rawBody());

        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
