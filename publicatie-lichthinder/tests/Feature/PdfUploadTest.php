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

    public function test_hardcoded_richtlijn_routes_are_removed(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_APPROVED])->save();
        $this->actingAs($user);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Lichthinder richtlijn');
        $this->get('/vieuw/richtlijn')->assertNotFound();
        $this->get('/vieuw/richtlijn/pdf')->assertNotFound();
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
            ->assertSee('data-pdf-search', false)
            ->assertSee('Zoek in dit document')
            ->assertSee('bg-white', false)
            ->assertSee($user->name);

        $this->get(route('pdfs.file', $pdfDocument))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('pdfs.thumbnail', $pdfDocument))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_approved_admin_can_upload_an_optional_cover(): void
    {
        Storage::fake('local');
        $user = $this->approvedAdmin();
        $this->actingAs($user);

        $this->post(route('pdfs.store'), [
            'name' => 'Document met eigen voorpagina',
            'pdf' => UploadedFile::fake()->createWithContent('document.pdf', '%PDF-1.4 test document'),
            'cover' => $this->fakePngThumbnail(),
        ])->assertRedirect(route('home'));

        $pdfDocument = PdfDocument::query()->sole();

        Storage::disk('local')->assertExists($pdfDocument->thumbnail_path);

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
        Storage::disk('local')->assertExists($pdfDocument->path);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-pdf-cover="'.route('pdfs.file', $pdfDocument).'"', false);
    }

    public function test_approved_admin_can_edit_pdf_details_without_replacing_the_file(): void
    {
        Storage::fake('local');
        $admin = $this->approvedAdmin();
        $this->actingAs($admin);

        Storage::disk('local')->put('pdfs/original.pdf', '%PDF-1.4 original');
        Storage::disk('local')->put('pdf-thumbnails/original.png', 'original thumbnail');
        $pdfDocument = PdfDocument::query()->create([
            'name' => 'Oude naam',
            'path' => 'pdfs/original.pdf',
            'thumbnail_path' => 'pdf-thumbnails/original.png',
        ]);

        $this->get(route('pdfs.edit', $pdfDocument))
            ->assertOk()
            ->assertSee('value="Oude naam"', false);

        $this->put(route('pdfs.update', $pdfDocument), [
            'name' => 'Nieuwe naam',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('role="status"', false)
            ->assertSee('bg-green-50', false)
            ->assertSee('PDF bijgewerkt.');

        $pdfDocument->refresh();
        $this->assertSame('Nieuwe naam', $pdfDocument->name);
        $this->assertSame('pdfs/original.pdf', $pdfDocument->path);
        $this->assertSame('pdf-thumbnails/original.png', $pdfDocument->thumbnail_path);
        Storage::disk('local')->assertExists($pdfDocument->path);
        Storage::disk('local')->assertExists($pdfDocument->thumbnail_path);
    }

    public function test_approved_admin_can_replace_a_pdf_and_its_cover(): void
    {
        Storage::fake('local');
        $admin = $this->approvedAdmin();
        $this->actingAs($admin);

        Storage::disk('local')->put('pdfs/original.pdf', '%PDF-1.4 original');
        Storage::disk('local')->put('pdf-thumbnails/original.png', 'original thumbnail');
        $pdfDocument = PdfDocument::query()->create([
            'name' => 'Lichtplan',
            'path' => 'pdfs/original.pdf',
            'thumbnail_path' => 'pdf-thumbnails/original.png',
        ]);

        $this->put(route('pdfs.update', $pdfDocument), [
            'name' => 'Bijgewerkt lichtplan',
            'pdf' => UploadedFile::fake()->createWithContent('nieuw.pdf', '%PDF-1.4 replacement'),
            'cover' => $this->fakePngThumbnail(),
        ])->assertRedirect(route('home'));

        $pdfDocument->refresh();
        $this->assertSame('Bijgewerkt lichtplan', $pdfDocument->name);
        $this->assertNotSame('pdfs/original.pdf', $pdfDocument->path);
        $this->assertNotSame('pdf-thumbnails/original.png', $pdfDocument->thumbnail_path);
        Storage::disk('local')->assertMissing('pdfs/original.pdf');
        Storage::disk('local')->assertMissing('pdf-thumbnails/original.png');
        Storage::disk('local')->assertExists($pdfDocument->path);
        Storage::disk('local')->assertExists($pdfDocument->thumbnail_path);
    }

    public function test_approved_admin_can_remove_a_cover_without_removing_the_pdf(): void
    {
        Storage::fake('local');
        $admin = $this->approvedAdmin();
        $this->actingAs($admin);

        Storage::disk('local')->put('pdfs/document.pdf', '%PDF-1.4 document');
        Storage::disk('local')->put('pdf-thumbnails/cover.png', 'cover');
        $pdfDocument = PdfDocument::query()->create([
            'name' => 'Document met voorpagina',
            'path' => 'pdfs/document.pdf',
            'thumbnail_path' => 'pdf-thumbnails/cover.png',
        ]);

        $this->get(route('pdfs.edit', $pdfDocument))
            ->assertOk()
            ->assertSee('Voorpagina verwijderen')
            ->assertSee('Document verwijderen');

        $this->delete(route('pdfs.thumbnail.destroy', $pdfDocument))
            ->assertRedirect(route('pdfs.edit', $pdfDocument));

        $this->get(route('pdfs.edit', $pdfDocument))
            ->assertOk()
            ->assertSee('role="status"', false)
            ->assertSee('bg-green-50', false)
            ->assertSee('Voorpagina verwijderd.');

        $this->assertNull($pdfDocument->fresh()->thumbnail_path);
        $this->assertDatabaseHas('pdf_documents', ['id' => $pdfDocument->id]);
        Storage::disk('local')->assertMissing('pdf-thumbnails/cover.png');
        Storage::disk('local')->assertExists('pdfs/document.pdf');
    }

    public function test_approved_admin_can_delete_a_pdf_and_its_stored_files(): void
    {
        Storage::fake('local');
        $admin = $this->approvedAdmin();
        $this->actingAs($admin);

        Storage::disk('local')->put('pdfs/document.pdf', '%PDF-1.4 document');
        Storage::disk('local')->put('pdf-thumbnails/cover.png', 'cover');
        $pdfDocument = PdfDocument::query()->create([
            'name' => 'Te verwijderen document',
            'path' => 'pdfs/document.pdf',
            'thumbnail_path' => 'pdf-thumbnails/cover.png',
        ]);

        $this->delete(route('pdfs.destroy', $pdfDocument))
            ->assertRedirect(route('home'));

        $this->assertDatabaseMissing('pdf_documents', ['id' => $pdfDocument->id]);
        Storage::disk('local')->assertMissing('pdfs/document.pdf');
        Storage::disk('local')->assertMissing('pdf-thumbnails/cover.png');
    }

    public function test_admin_can_add_tabs_that_the_viewer_uses(): void
    {
        Storage::fake('local');
        $this->actingAs($this->approvedAdmin());

        Storage::disk('local')->put('pdfs/document.pdf', '%PDF-1.4 document');
        $pdfDocument = PdfDocument::query()->create(['name' => 'Document', 'path' => 'pdfs/document.pdf']);

        $this->put(route('pdfs.update', $pdfDocument), [
            'name' => 'Document',
            'tabs' => [
                ['title' => 'Bijlagen', 'page' => '12'],
                ['title' => '', 'page' => ''],
                ['title' => 'Inleiding', 'page' => '2'],
            ],
        ])->assertRedirect(route('home'));

        $this->assertSame([
            ['title' => 'Inleiding', 'page' => 2],
            ['title' => 'Bijlagen', 'page' => 12],
        ], $pdfDocument->refresh()->page_names);

        $this->get(route('pdfs.edit', $pdfDocument))->assertOk()->assertSee('value="Inleiding"', false);
        $this->get(route('pdfs.show', $pdfDocument))->assertOk()->assertSee('Inleiding');

        $this->put(route('pdfs.update', $pdfDocument), [
            'name' => 'Document',
            'tabs' => [['title' => 'Zonder pagina', 'page' => '']],
        ])->assertSessionHasErrors('tabs.0.page');
    }

    public function test_upload_rejects_files_that_are_not_pdfs(): void
    {
        Storage::fake('local');
        $user = $this->approvedAdmin();
        $this->actingAs($user);

        $this->followingRedirects()->from(route('add-pdf'))->post(route('pdfs.store'), [
            'name' => 'Geen PDF',
            'pdf' => UploadedFile::fake()->create('document.txt', 10, 'text/plain'),
            'thumbnail' => $this->fakePngThumbnail(),
        ])->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('bg-red-50', false);

        $this->assertDatabaseCount('pdf_documents', 0);
    }

    public function test_approved_user_cannot_see_or_use_pdf_upload(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_APPROVED])->save();
        $this->actingAs($user);
        $pdfDocument = PdfDocument::query()->create([
            'name' => 'Bestaand document',
            'path' => 'pdfs/bestaand.pdf',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('PDF toevoegen')
            ->assertDontSee('Bewerken')
            ->assertDontSee(route('add-pdf'));

        $this->get(route('add-pdf'))->assertForbidden();
        $this->post(route('pdfs.store'))->assertForbidden();
        $this->get(route('pdfs.edit', $pdfDocument))->assertForbidden();
        $this->put(route('pdfs.update', $pdfDocument))->assertForbidden();
        $this->delete(route('pdfs.thumbnail.destroy', $pdfDocument))->assertForbidden();
        $this->delete(route('pdfs.destroy', $pdfDocument))->assertForbidden();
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
