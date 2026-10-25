<?php

namespace App\Policies;

use App\Models\AidDistribution;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AidDistributionPolicy
{
    public function viewAny(User $user): Response
    {
        return Response::allow();
    }

    public function view(User $user, AidDistribution $distribution): Response
    {
        return Response::allow();
    }

    public function create(User $user): Response
    {
        return Response::allow();
    }

    public function update(User $user, AidDistribution $distribution): Response
    {
        return $distribution->isDraft()
            ? Response::allow()
            : Response::deny('توزيع العطاء معتمد ولا يمكن تعديله.');
    }

    public function finalize(User $user, AidDistribution $distribution): Response
    {
        if (! $user->isAdmin()) {
            return Response::deny('إتمام توزيع العطاء متاح للمدير فقط.');
        }

        return $distribution->isDraft()
            ? Response::allow()
            : Response::deny('توزيع العطاء معتمد بالفعل.');
    }

    public function delete(User $user, AidDistribution $distribution): Response
    {
        if (! $user->isAdmin()) {
            return Response::deny('حذف توزيعات العطاء متاح للمدير فقط.');
        }

        return $distribution->isDraft()
            ? Response::allow()
            : Response::deny('لا يمكن حذف توزيع عطاء معتمد.');
    }
}
