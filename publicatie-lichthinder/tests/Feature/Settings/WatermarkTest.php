<?php

namespace Tests\Feature\Settings;

use App\Livewire\Settings\Watermark;
use App\Models\PdfDocument;
use App\Models\User;
use App\Services\WatermarkSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WatermarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_the_watermark_and_the_viewer_uses_it(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'approval_status' => User::APPROVAL_APPROVED]);
        $this->actingAs($admin);

        $this->get(route('watermark.edit'))->assertOk()->assertSee('data-watermark-preview', false);

        Livewire::test(Watermark::class)
            ->set('opacity', 40)
            ->set('size', 150)
            ->set('density', 60)
            ->set('color', 210)
            ->set('angle', -15)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['opacity' => 40, 'size' => 150, 'density' => 60, 'color' => 210, 'angle' => -15], WatermarkSettings::get());

        Livewire::test(Watermark::class)->set('opacity', 0)->set('angle', 120)->call('save')->assertHasErrors(['opacity', 'angle']);

        $pdfDocument = PdfDocument::query()->create(['name' => 'Document', 'path' => 'pdfs/document.pdf']);
        $this->get(route('pdfs.show', $pdfDocument))
            ->assertSee(e(json_encode(['opacity' => 40, 'size' => 150, 'density' => 60, 'color' => 210, 'angle' => -15])), false);
    }

    public function test_users_who_are_not_admin_cannot_change_the_watermark(): void
    {
        $user = User::factory()->create(['approval_status' => User::APPROVAL_APPROVED]);
        $this->actingAs($user);

        $this->get(route('watermark.edit'))->assertForbidden();
        $this->get(route('profile.edit'))->assertDontSee('Watermerk');
    }
}
