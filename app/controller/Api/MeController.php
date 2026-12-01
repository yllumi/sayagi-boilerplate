<?php

namespace app\controller\Api;

use app\support\ApiResponse;
use app\support\UserPresenter;
use support\Db;
use support\Request;

final class MeController
{
    public function show(Request $request)
    {
        $user = $request->user;

        if (!$user) {
            return ApiResponse::error('Tidak terautentikasi.', 401);
        }

        $role = null;
        $privileges = [];

        if ($user->role_id !== null) {
            $role = Db::table(panelTable('roles'))->where('id', $user->role_id)->first();
            $privileges = rolePrivileges((int) $user->role_id);
        }

        return ApiResponse::success([
            'user' => UserPresenter::make($user),
            'role' => $role ? [
                'id' => (int) $role->id,
                'name' => $role->role_name,
                'slug' => $role->role_slug,
            ] : null,
            'is_super' => (int) $user->role_id === 1,
            'privileges' => $privileges,
            'claims' => $request->jwt,
        ]);
    }
}
