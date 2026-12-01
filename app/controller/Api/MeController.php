<?php

declare(strict_types=1);

namespace app\controller\Api;

use app\support\ApiResponse;
use app\support\Authorization;
use app\support\ErrorCode;
use app\support\UserPresenter;
use support\Db;
use support\Request;

final class MeController
{
    public function show(Request $request)
    {
        $user = $request->user;

        if (!$user) {
            return ApiResponse::fail(ErrorCode::AuthTokenInvalid);
        }

        $role = null;
        $privileges = Authorization::privileges($user);

        if ($user->role_id !== null) {
            $role = Db::table(panelTable('roles'))->where('id', $user->role_id)->first();
        }

        return ApiResponse::success([
            'user' => UserPresenter::make($user),
            'role' => $role ? [
                'id' => (int) $role->id,
                'name' => $role->role_name,
                'slug' => $role->role_slug,
            ] : null,
            'is_super' => Authorization::isSuper($user),
            'privileges' => $privileges,
            'claims' => $request->jwt,
        ]);
    }
}
