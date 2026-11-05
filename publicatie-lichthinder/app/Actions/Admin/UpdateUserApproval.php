<?php

namespace App\Actions\Admin;

use App\Mail\AccountApprovalResult;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class UpdateUserApproval
{
    public function execute(User $user, string $status): ?bool
    {
        [$allowed, $changed] = DB::transaction(function () use ($user, $status): array {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->is(auth()->user())
                && $lockedUser->approval_status === User::APPROVAL_APPROVED
                && $status !== User::APPROVAL_APPROVED) {
                return [false, false];
            }

            if ($lockedUser->approval_status === $status) {
                return [true, false];
            }

            $lockedUser->forceFill(['approval_status' => $status])->save();

            return [true, true];
        });

        if ($allowed && $changed && in_array($status, [User::APPROVAL_APPROVED, User::APPROVAL_REJECTED], true)) {
            Mail::to($user->email)->queue(new AccountApprovalResult($user->fresh(), $status));
        }

        return $allowed ? $changed : null;
    }
}
