<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\UserManagement;
use App\Mail\AccountApprovalResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_default_to_the_user_role(): void
    {
        $user = User::factory()->create();

        $this->assertSame(User::ROLE_USER, $user->fresh()->role);
        $this->assertFalse($user->isAdmin());
        $this->assertFalse(Schema::hasColumn('users', 'is_approved'));
    }

    public function test_regular_users_cannot_open_user_management(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_APPROVED])->save();

        $this->actingAs($user);

        $this->get(route('admin.users'))
            ->assertForbidden();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(__('Gebruikersbeheer'));
    }

    public function test_admin_can_view_users_and_change_their_roles(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'approval_status' => User::APPROVAL_APPROVED])->save();
        $user = User::factory()->create();

        $this->actingAs($admin);

        $this->get(route('admin.users'))
            ->assertOk()
            ->assertSee(__('Gebruikersbeheer'))
            ->assertSee($user->email);

        $component = Livewire::test(UserManagement::class)
            ->call('requestRoleChange', $user->id, User::ROLE_ADMIN)
            ->assertSee(__('Rolwijziging bevestigen'))
            ->assertSee(__('Een beheerdersrol geeft toegang tot gebruikersbeheer en gevoelige instellingen.'));

        $this->assertFalse($user->fresh()->isAdmin());

        $component->call('confirmRoleChange')
            ->assertHasNoErrors();

        $this->assertTrue($user->fresh()->isAdmin());
    }

    public function test_admin_can_open_and_close_the_mobile_user_editor(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'approval_status' => User::APPROVAL_APPROVED])->save();
        $user = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(UserManagement::class)
            ->call('openUserEditor', $user->id)
            ->assertSet('editingUserId', $user->id)
            ->assertSee($user->email)
            ->assertSeeHtml('id="mobile-user-role"')
            ->assertSeeHtml('id="mobile-user-approval"')
            ->call('closeUserEditor')
            ->assertSet('editingUserId', null);
    }

    public function test_admin_can_view_but_not_change_their_own_account(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'approval_status' => User::APPROVAL_APPROVED])->save();

        $this->actingAs($admin);

        Livewire::test(UserManagement::class)
            ->call('openUserEditor', $admin->id)
            ->assertSet('editingUserId', $admin->id)
            ->assertSee($admin->email)
            ->assertSee(__('Je kunt je eigen rol en goedkeuringsstatus niet aanpassen.'))
            ->assertSeeHtml('title="Je kunt je eigen rol niet aanpassen."')
            ->assertSeeHtml('title="Je kunt je eigen goedkeuringsstatus niet aanpassen."')
            ->assertSeeHtml('disabled')
            ->call('requestRoleChange', $admin->id, User::ROLE_USER)
            ->assertSet('pendingRoleUserId', $admin->id)
            ->call('confirmRoleChange')
            ->assertHasErrors(["roles.{$admin->id}"])
            ->assertSet("roles.{$admin->id}", User::ROLE_ADMIN)
            ->call('requestApprovalChange', $admin->id, User::APPROVAL_PENDING)
            ->assertSet('pendingApprovalUserId', $admin->id)
            ->call('confirmApprovalChange')
            ->assertHasErrors(["approvals.{$admin->id}"])
            ->assertSet("approvals.{$admin->id}", User::APPROVAL_APPROVED);

        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);
        $this->assertSame(User::APPROVAL_APPROVED, $admin->fresh()->approval_status);
    }

    public function test_admin_can_cancel_a_role_change(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'approval_status' => User::APPROVAL_APPROVED])->save();
        $user = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(UserManagement::class)
            ->call('requestRoleChange', $user->id, User::ROLE_ADMIN)
            ->call('cancelRoleChange')
            ->assertSet("roles.{$user->id}", User::ROLE_USER)
            ->assertSet('pendingRoleUserId', null)
            ->assertSet('pendingRole', null)
            ->assertHasNoErrors();

        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_admin_can_approve_and_unapprove_users_after_confirmation(): void
    {
        Mail::fake();

        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'approval_status' => User::APPROVAL_APPROVED])->save();
        $user = User::factory()->create();

        $this->actingAs($admin);

        $component = Livewire::test(UserManagement::class)
            ->assertSee(__('In afwachting'))
            ->call('requestApprovalChange', $user->id, User::APPROVAL_APPROVED)
            ->assertSee(__('Goedkeuring wijzigen'))
            ->assertSet('pendingApprovalUserId', $user->id)
            ->assertSet('pendingApproval', User::APPROVAL_APPROVED);

        $this->assertSame(User::APPROVAL_PENDING, $user->fresh()->approval_status);

        $component->call('confirmApprovalChange')
            ->assertHasNoErrors()
            ->assertSee(__('Goedgekeurd'));

        $this->assertSame(User::APPROVAL_APPROVED, $user->fresh()->approval_status);
        Mail::assertQueued(AccountApprovalResult::class, function (AccountApprovalResult $mail) use ($user): bool {
            return $mail->user->is($user)
                && $mail->status === User::APPROVAL_APPROVED
                && $mail->hasTo($user->email)
                && str_contains($mail->render(), 'Je account is goedgekeurd');
        });

        $component->call('requestApprovalChange', $user->id, User::APPROVAL_PENDING)
            ->assertSet('pendingApproval', User::APPROVAL_PENDING)
            ->call('confirmApprovalChange')
            ->assertHasNoErrors()
            ->assertSee(__('In afwachting'));

        $this->assertSame(User::APPROVAL_PENDING, $user->fresh()->approval_status);
    }

    public function test_admin_can_cancel_an_approval_change(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'approval_status' => User::APPROVAL_APPROVED])->save();
        $user = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(UserManagement::class)
            ->call('requestApprovalChange', $user->id, User::APPROVAL_APPROVED)
            ->call('cancelApprovalChange')
            ->assertSet("approvals.{$user->id}", User::APPROVAL_PENDING)
            ->assertSet('pendingApprovalUserId', null)
            ->assertSet('pendingApproval', null)
            ->assertHasNoErrors();

        $this->assertSame(User::APPROVAL_PENDING, $user->fresh()->approval_status);
    }

    public function test_admin_can_reject_a_user_after_confirmation(): void
    {
        Mail::fake();

        $admin = User::factory()->create();
        $admin->forceFill([
            'role' => User::ROLE_ADMIN,
            'approval_status' => User::APPROVAL_APPROVED,
        ])->save();
        $user = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(UserManagement::class)
            ->call('requestApprovalChange', $user->id, User::APPROVAL_REJECTED)
            ->assertSee(__('Afgekeurd'))
            ->call('confirmApprovalChange')
            ->assertHasNoErrors()
            ->assertSet("approvals.{$user->id}", User::APPROVAL_REJECTED);

        $this->assertSame(User::APPROVAL_REJECTED, $user->fresh()->approval_status);
        $this->assertSame(User::APPROVAL_REJECTED, $user->fresh()->approval_status);
        Mail::assertQueued(AccountApprovalResult::class, function (AccountApprovalResult $mail) use ($user): bool {
            return $mail->user->is($user)
                && $mail->status === User::APPROVAL_REJECTED
                && $mail->hasTo($user->email)
                && str_contains($mail->render(), 'Je account is afgekeurd');
        });
    }

    public function test_signed_email_approval_link_requires_admin_confirmation(): void
    {
        Mail::fake();

        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'approval_status' => User::APPROVAL_APPROVED])->save();
        $user = User::factory()->create();

        $url = URL::temporarySignedRoute(
            'admin.users.approval.confirm',
            now()->addMinutes(10),
            ['user' => $user->id, 'status' => User::APPROVAL_APPROVED],
        );

        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee(__('Account goedkeuren'));

        $this->assertSame(User::APPROVAL_PENDING, $user->fresh()->approval_status);

        $this->post($url)
            ->assertRedirect(route('admin.users', absolute: false));

        $this->assertSame(User::APPROVAL_APPROVED, $user->fresh()->approval_status);
        Mail::assertQueued(AccountApprovalResult::class, fn (AccountApprovalResult $mail): bool => $mail->user->is($user)
            && $mail->status === User::APPROVAL_APPROVED
            && $mail->hasTo($user->email));
    }

    public function test_signed_email_approval_link_rejects_non_admins_and_invalid_signatures(): void
    {
        $user = User::factory()->create();
        $url = URL::temporarySignedRoute(
            'admin.users.approval.confirm',
            now()->addMinutes(10),
            ['user' => $user->id, 'status' => User::APPROVAL_REJECTED],
        );

        $this->actingAs($user)->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url.'&tampered=1')->assertForbidden();

        $this->assertSame(User::APPROVAL_PENDING, $user->fresh()->approval_status);
    }

    public function test_admin_cannot_revoke_their_own_approval(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'approval_status' => User::APPROVAL_APPROVED])->save();

        $this->actingAs($admin);

        Livewire::test(UserManagement::class)
            ->call('requestApprovalChange', $admin->id, User::APPROVAL_PENDING)
            ->call('confirmApprovalChange')
            ->assertHasErrors(["approvals.{$admin->id}"]);

        $this->assertSame(User::APPROVAL_APPROVED, $admin->fresh()->approval_status);
    }

    public function test_admin_cannot_demote_themselves_or_the_last_admin(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'approval_status' => User::APPROVAL_APPROVED])->save();

        $this->actingAs($admin);

        Livewire::test(UserManagement::class)
            ->call('requestRoleChange', $admin->id, User::ROLE_USER)
            ->call('confirmRoleChange')
            ->assertHasErrors(["roles.{$admin->id}"]);

        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_console_command_promotes_an_existing_user_to_admin(): void
    {
        $user = User::factory()->create();

        $this->artisan('users:make-admin', ['email' => $user->email])
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->isAdmin());
    }

    public function test_console_command_reports_an_unknown_user(): void
    {
        $this->artisan('users:make-admin', ['email' => 'unknown@example.test'])
            ->assertFailed();
    }
}
