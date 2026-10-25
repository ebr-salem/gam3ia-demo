<?php

namespace App\Policies;

use App\Models\Family;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class FamilyPolicy
{
    public function viewAny(User $user): Response
    {
        return Response::allow();
    }

    public function view(User $user, Family $family): Response
    {
        return Response::allow();
    }

    public function create(User $user): Response
    {
        return Response::allow();
    }

    public function update(User $user, Family $family): Response
    {
        return Response::allow();
    }

    public function delete(User $user, Family $family): Response
    {
        return $user->isAdmin()
            ? Response::allow()
            : Response::deny('حذف الأسر متاح للمدير فقط.');
    }
}
