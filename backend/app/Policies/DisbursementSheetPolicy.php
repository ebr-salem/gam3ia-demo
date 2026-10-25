<?php

namespace App\Policies;

use App\Models\DisbursementSheet;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DisbursementSheetPolicy
{
    public function viewAny(User $user): Response
    {
        return Response::allow();
    }

    public function view(User $user, DisbursementSheet $sheet): Response
    {
        return Response::allow();
    }

    public function create(User $user): Response
    {
        return Response::allow();
    }

    public function update(User $user, DisbursementSheet $sheet): Response
    {
        return $sheet->isDraft()
            ? Response::allow()
            : Response::deny('لا يمكن تعديل كشف صرف معتمد.');
    }

    public function finalize(User $user, DisbursementSheet $sheet): Response
    {
        if (! $user->isAdmin()) {
            return Response::deny('إتمام كشف الصرف متاح للمدير فقط.');
        }

        return $sheet->isDraft()
            ? Response::allow()
            : Response::deny('كشف الصرف معتمد بالفعل.');
    }

    public function delete(User $user, DisbursementSheet $sheet): Response
    {
        if (! $user->isAdmin()) {
            return Response::deny('حذف كشوف الصرف متاح للمدير فقط.');
        }

        return $sheet->isDraft()
            ? Response::allow()
            : Response::deny('لا يمكن حذف كشف صرف معتمد.');
    }
}
