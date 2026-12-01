<?php

declare(strict_types=1);

namespace app\controller\Api;

use app\support\ApiResponse;
use app\support\Feature;
use support\Request;

final class FeaturesController
{
    public function index(Request $request)
    {
        return ApiResponse::success(
            Feature::all(),
            'OK',
            200,
            [],
            ['Cache-Control' => 'no-store'],
        );
    }
}
