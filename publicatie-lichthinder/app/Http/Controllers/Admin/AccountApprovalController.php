<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\UpdateUserApproval;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountApprovalController
{
    public function confirm(Request $request, User $user, string $status): View
    {
        abort_unless(in_array($status, [User::APPROVAL_APPROVED, User::APPROVAL_REJECTED], true), 404);

        return view('admin.users.approval-confirm', compact('user', 'status'));
    }

    public function update(
        Request $request,
        User $user,
        string $status,
        UpdateUserApproval $updateUserApproval,
    ): RedirectResponse {
        abort_unless(in_array($status, [User::APPROVAL_APPROVED, User::APPROVAL_REJECTED], true), 404);

        if ($updateUserApproval->execute($user, $status) === null) {
            return redirect()->route('admin.users')
                ->withErrors(['approval' => __('Je kunt je eigen goedkeuring niet intrekken.')]);
        }

        $message = $status === User::APPROVAL_APPROVED
            ? __(':name is goedgekeurd.', ['name' => $user->name])
            : __(':name is afgekeurd.', ['name' => $user->name]);

        return redirect()->route('admin.users')->with('status', $message);
    }
}
