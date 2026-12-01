<?php

namespace app\pages\dashboard;

use app\pages\BaseController;
use support\Db;
use support\Request;
use Throwable;
use Yllumi\Sayagi\attributes\FrontendRoute;

/**
 * User dashboard rendered by the sayagi page router.
 *
 * This is the web (non-PWA) surface for end users. It reuses the sayagi panel
 * session, so a user who signed in at /panel/auth/login is recognised here.
 */
#[FrontendRoute(route: 'dashboard', preload: true)]
class PageController extends BaseController
{
    public function getData(Request $request): void
    {
        $user = $this->panelSessionUser();

        $this->data['currentUser'] = $user;
        $this->data['roleName'] = $user ? $this->roleName((int) ($user['role_id'] ?? 0)) : null;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function panelSessionUser(): ?array
    {
        try {
            $user = session('user');
        } catch (Throwable) {
            return null;
        }

        return is_array($user) && isset($user['user_id']) ? $user : null;
    }

    private function roleName(int $roleId): ?string
    {
        if ($roleId <= 0) {
            return null;
        }

        try {
            $role = Db::table(panelTable('roles'))->where('id', $roleId)->first();
        } catch (Throwable) {
            return null;
        }

        return $role->role_name ?? null;
    }
}
