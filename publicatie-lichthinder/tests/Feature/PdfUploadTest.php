<?php

namespace Tests\Feature;

use App\Models\PdfDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PdfUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_richtlijn_disables_pdf_context_menu_and_new_tab_fallback(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_APPROVED])->save();
        $this->actingAs($user);

        $this->get(route('richtlijn'))
            ->assertOk()
            ->assertSee(route('richtlijn.pdf'))
            ->assertSee('data-pdf-viewer', false)
            ->assertSee('data-restrict-pdf-interaction', false)
            ->assertDontSee('data-pdf-fallback', false)
            ->assertSee('data-page-label="Pagina __page__"', false);

        $this->get(route('richtlijn.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_approved_admin_can_upload_a_pdf_and_open_it_from_home(): void
    {
        Storage::fake('local');
        $user = $this->approvedAdmin();
        $this->actingAs($user);

        $this->post(route('pdfs.store'), [
            'name' => 'Mijn lichtplan',
            'pdf' => UploadedFile::fake()->createWithContent('lichtplan.pdf', '%PDF-1.4 test document'),
            'thumbnail' => $this->fakePngThumbnail(),
        ])->assertRedirect(route('home'));

        $pdfDocument = PdfDocument::query()->sole();

        $this->assertSame('Mijn lichtplan', $pdfDocument->name);
        Storage::disk('local')->assertExists($pdfDocument->path);
        Storage::disk('local')->assertExists($pdfDocument->thumbnail_path);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Mijn lichtplan')
            ->assertSee(route('add-pdf'))
            ->assertSee(route('pdfs.thumbnail', $pdfDocument))
            ->assertSee(route('pdfs.show', $pdfDocument))
            ->assertSee('wire:navigate', false)
            ->assertDontSee('target="_blank"', false);

        $this->get(route('pdfs.show', $pdfDocument))
            ->assertOk()
            ->assertSee('Mijn lichtplan')
            ->assertSee(route('pdfs.file', $pdfDocument))
            ->assertSee('data-pdf-viewer', false)
            ->assertSee('data-restrict-pdf-interaction', false)
            ->assertDontSee('data-pdf-fallback', false)
            ->assertSee('data-pdf-pages', false)
            ->assertSee('bg-white', false)
            ->assertSee($user->name);

        $this->get(route('pdfs.file', $pdfDocument))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('pdfs.thumbnail', $pdfDocument))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_approved_admin_can_upload_an_optional_cover_and_page_names(): void
    {
        Storage::fake('local');
        $user = $this->approvedAdmin();
        $this->actingAs($user);

        $this->post(route('pdfs.store'), [
            'name' => 'Document met eigen pagina’s',
            'pdf' => UploadedFile::fake()->createWithContent('document.pdf', '%PDF-1.4 test document'),
            'cover' => $this->fakePngThumbnail(),
            'page_names' => [
                1 => 'Voorwoord',
                2 => 'Inleiding',
            ],
        ])->assertRedirect(route('home'));

        $pdfDocument = PdfDocument::query()->sole();

        $this->assertSame(['1' => 'Voorwoord', '2' => 'Inleiding'], $pdfDocument->page_names);
        Storage::disk('local')->assertExists($pdfDocument->thumbnail_path);

        $this->get(route('pdfs.show', $pdfDocument))
            ->assertOk()
            ->assertSee('data-page-names="{&quot;1&quot;:&quot;Voorwoord&quot;,&quot;2&quot;:&quot;Inleiding&quot;}"', false);

        $this->get(route('pdfs.thumbnail', $pdfDocument))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_approved_admin_can_upload_a_pdf_without_a_cover_or_javascript_thumbnail(): void
    {
        Storage::fake('local');
        $user = $this->approvedAdmin();
        $this->actingAs($user);

        $this->post(route('pdfs.store'), [
            'name' => 'Document zonder voorpagina',
            'pdf' => UploadedFile::fake()->createWithContent('document.pdf', '%PDF-1.4 test document'),
        ])->assertRedirect(route('home'));

        $pdfDocument = PdfDocument::query()->sole();

        $this->assertNull($pdfDocument->thumbnail_path);
        $this->assertSame([], $pdfDocument->page_names);
        Storage::disk('local')->assertExists($pdfDocument->path);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-pdf-cover="'.route('pdfs.file', $pdfDocument).'"', false);
    }

    public function test_upload_rejects_files_that_are_not_pdfs(): void
    {
        Storage::fake('local');
        $user = $this->approvedAdmin();
        $this->actingAs($user);

        $this->from(route('add-pdf'))->post(route('pdfs.store'), [
            'name' => 'Geen PDF',
            'pdf' => UploadedFile::fake()->create('document.txt', 10, 'text/plain'),
            'thumbnail' => $this->fakePngThumbnail(),
        ])->assertSessionHasErrors('pdf');

        $this->assertDatabaseCount('pdf_documents', 0);
    }

    public function test_approved_user_cannot_see_or_use_pdf_upload(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_APPROVED])->save();
        $this->actingAs($user);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('PDF toevoegen')
            ->assertDontSee(route('add-pdf'));

        $this->get(route('add-pdf'))->assertForbidden();
        $this->post(route('pdfs.store'))->assertForbidden();
        $this->assertDatabaseCount('pdf_documents', 0);
    }

    public function test_home_renders_the_first_page_for_documents_without_a_saved_thumbnail(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_APPROVED])->save();
        $this->actingAs($user);

        $pdfDocument = PdfDocument::query()->create([
            'name' => 'Oud document',
            'path' => 'pdfs/oud-document.pdf',
            'thumbnail_path' => null,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-pdf-cover="'.route('pdfs.file', $pdfDocument).'"', false)
            ->assertSee('class="hidden max-h-full max-w-full"', false)
            ->assertSee('data-pdf-cover-placeholder', false)
            ->assertDontSee('De voorpagina kon niet worden geladen.');
    }

    private function fakePngThumbnail(): UploadedFile
    {
        $contents = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC', true);

        $this->assertNotFalse($contents);

        return UploadedFile::fake()->createWithContent('thumbnail.png', $contents);
    }

    private function approvedAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill([
            'approval_status' => User::APPROVAL_APPROVED,
            'role' => User::ROLE_ADMIN,
        ])->save();

        return $admin;
    }
}
