<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->adminOnly($user);
    }

    public function create(User $user): Response
    {
        return $this->adminOnly($user);
    }

    public function update(User $user, User $model): Response
    {
        return $this->adminOnly($user);
    }

    public function delete(User $user, User $model): Response
    {
        if (! $user->isAdmin()) {
            return Response::deny('إدارة المستخدمين متاحة للمدير فقط.');
        }

        return $user->id !== $model->id
            ? Response::allow()
            : Response::deny('لا يمكن حذف حساب المستخدم الحالي.');
    }

    private function adminOnly(User $user): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : Response::deny('إدارة المستخدمين متاحة للمدير فقط.');
    }
}
