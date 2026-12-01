<?php

namespace app\controller\Api;

use app\service\JwtService;
use app\support\ApiResponse;
use app\support\RequestInput;
use app\support\UserPresenter;
use support\Db;
use support\Request;
use Throwable;
use Yllumi\Sayagi\libraries\Phpass;

final class AuthController
{
    public function login(Request $request)
    {
        $input = RequestInput::all($request);
        $login = trim((string) ($input['username'] ?? $input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($login === '' || $password === '') {
            return ApiResponse::error('Username/email dan password wajib diisi.', 422);
        }

        try {
            $user = Db::table(panelTable('users'))
                ->where('username', $login)
                ->orWhere('email', $login)
                ->first();
        } catch (Throwable $e) {
            return ApiResponse::error('Database belum siap. Jalankan `composer migrate` dan `composer seed`.', 503);
        }

        if (!$user) {
            return ApiResponse::error('Username/email atau password salah.', 401);
        }

        if ((string) ($user->status ?? '') !== 'active') {
            return ApiResponse::error('Akun tidak aktif. Hubungi administrator.', 403);
        }

        $phpass = new Phpass();

        if (!$phpass->CheckPassword($password, (string) $user->password)) {
            return ApiResponse::error('Username/email atau password salah.', 401);
        }

        try {
            $token = JwtService::issue([
                'sub' => (string) $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role_id' => $user->role_id !== null ? (int) $user->role_id : null,
            ]);
        } catch (Throwable $e) {
            return ApiResponse::error($e->getMessage(), 503);
        }

        try {
            Db::table(panelTable('users'))->where('id', $user->id)->update([
                'last_login' => date('Y-m-d H:i:s'),
            ]);
            $user->last_login = date('Y-m-d H:i:s');
        } catch (Throwable) {
            // Login already succeeded; failing to record last_login is non-fatal.
        }

        return ApiResponse::success([
            'token' => $token['token'],
            'token_type' => 'Bearer',
            'expires_in' => $token['expires_in'],
            'expires_at' => $token['expires_at'],
            'user' => UserPresenter::make($user),
        ], 'Login berhasil.');
    }

    public function logout(Request $request)
    {
        return ApiResponse::success(null, 'Logout berhasil. Hapus token di sisi klien.');
    }
}
