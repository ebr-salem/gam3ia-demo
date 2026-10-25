<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class SettingPolicy
{
    public function viewAny(User $user): Response
    {
        return Response::allow();
    }

    public function update(User $user): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : Response::deny('إعدادات مبالغ التوزيع متاحة للمدير فقط.');
    }
}
