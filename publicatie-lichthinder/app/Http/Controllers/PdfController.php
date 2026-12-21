<?php

namespace App\Http\Controllers;

use App\Models\PdfDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PdfController extends Controller
{
    public function home(): View
    {
        return view('home', [
            'pdfDocuments' => PdfDocument::query()->latest()->get(),
        ]);
    }

    public function create(): View
    {
        return view('add-pdf', ['pdfDocument' => null]);
    }

    public function edit(PdfDocument $pdfDocument): View
    {
        return view('add-pdf', compact('pdfDocument'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'pdf' => ['required', 'file', 'mimes:pdf'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'thumbnail' => ['nullable', 'file', 'mimes:png', 'max:2048'],
            'tabs' => ['nullable', 'array', 'max:200'],
            'tabs.*.title' => ['nullable', 'required_with:tabs.*.page', 'string', 'max:255'],
            'tabs.*.page' => ['nullable', 'required_with:tabs.*.title', 'integer', 'min:1', 'max:100000'],
        ], [
            'pdf.uploaded' => 'De PDF is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
            'cover.uploaded' => 'De voorpagina-afbeelding is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
            'thumbnail.uploaded' => 'De voorpagina-afbeelding is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
            'tabs.*.title.required_with' => 'Vul bij elke tab een titel in.',
            'tabs.*.page.required_with' => 'Vul bij elke tab een paginanummer in.',
            'tabs.*.page.integer' => 'Het paginanummer van een tab moet een getal zijn.',
            'tabs.*.page.min' => 'Het paginanummer van een tab moet 1 of hoger zijn.',
        ]);

        $path = $validated['pdf']->store('pdfs', 'local');
        $thumbnail = $validated['cover'] ?? $validated['thumbnail'] ?? null;
        $thumbnailPath = $thumbnail?->store('pdf-thumbnails', 'local');

        if ($path === false || ($thumbnail !== null && $thumbnailPath === false)) {
            if (is_string($path)) {
                Storage::disk('local')->delete($path);
            }

            throw new \RuntimeException('The PDF or its thumbnail could not be stored.');
        }

        PdfDocument::query()->create([
            'name' => $validated['name'],
            'path' => $path,
            'thumbnail_path' => $thumbnailPath,
            'page_names' => $this->tabs($validated),
        ]);

        return redirect()->route('home')->with('status', 'PDF toegevoegd.');
    }

    public function update(Request $request, PdfDocument $pdfDocument): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'pdf' => ['nullable', 'file', 'mimes:pdf'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'thumbnail' => ['nullable', 'file', 'mimes:png', 'max:2048'],
            'tabs' => ['nullable', 'array', 'max:200'],
            'tabs.*.title' => ['nullable', 'required_with:tabs.*.page', 'string', 'max:255'],
            'tabs.*.page' => ['nullable', 'required_with:tabs.*.title', 'integer', 'min:1', 'max:100000'],
        ], [
            'pdf.uploaded' => 'De PDF is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
            'cover.uploaded' => 'De voorpagina-afbeelding is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
            'thumbnail.uploaded' => 'De voorpagina-afbeelding is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
            'tabs.*.title.required_with' => 'Vul bij elke tab een titel in.',
            'tabs.*.page.required_with' => 'Vul bij elke tab een paginanummer in.',
            'tabs.*.page.integer' => 'Het paginanummer van een tab moet een getal zijn.',
            'tabs.*.page.min' => 'Het paginanummer van een tab moet 1 of hoger zijn.',
        ]);

        $disk = Storage::disk('local');
        $oldPath = $pdfDocument->path;
        $oldThumbnailPath = $pdfDocument->thumbnail_path;
        $newPath = isset($validated['pdf'])
            ? $validated['pdf']->store('pdfs', 'local')
            : null;
        $thumbnail = $validated['cover'] ?? $validated['thumbnail'] ?? null;
        $newThumbnailPath = $thumbnail?->store('pdf-thumbnails', 'local');

        if (($newPath !== null && $newPath === false) || ($thumbnail !== null && $newThumbnailPath === false)) {
            if (is_string($newPath)) {
                $disk->delete($newPath);
            }

            throw new \RuntimeException('The PDF or its thumbnail could not be stored.');
        }

        $pdfDocument->update([
            'name' => $validated['name'],
            'path' => $newPath ?? $oldPath,
            'thumbnail_path' => $newThumbnailPath
                ?? ($newPath !== null ? null : $oldThumbnailPath),
            'page_names' => $this->tabs($validated),
        ]);

        if ($newPath !== null && $oldPath !== $newPath) {
            $disk->delete($oldPath);
        }

        $currentThumbnailPath = $pdfDocument->thumbnail_path;

        if ($oldThumbnailPath && $oldThumbnailPath !== $currentThumbnailPath) {
            $disk->delete($oldThumbnailPath);
        }

        return redirect()->route('home')->with('status', 'PDF bijgewerkt.');
    }

    public function removeThumbnail(PdfDocument $pdfDocument): RedirectResponse
    {
        if ($pdfDocument->thumbnail_path) {
            $deleted = Storage::disk('local')->delete($pdfDocument->thumbnail_path);

            if (! $deleted) {
                throw new \RuntimeException('The PDF cover could not be deleted.');
            }

            $pdfDocument->update(['thumbnail_path' => null]);
        }

        return redirect()->route('pdfs.edit', $pdfDocument)->with('status', 'Voorpagina verwijderd.');
    }

    public function destroy(PdfDocument $pdfDocument): RedirectResponse
    {
        $paths = array_filter([$pdfDocument->path, $pdfDocument->thumbnail_path]);

        // Remove the record first, so a failed file delete never leaves a record without its file.
        $pdfDocument->delete();

        if ($paths !== []) {
            Storage::disk('local')->delete($paths);
        }

        return redirect()->route('home')->with('status', 'PDF verwijderd.');
    }

    /**
     * The tabs entered by hand, without empty rows and sorted by page.
     *
     * @param  array<string, mixed>  $validated
     * @return list<array{title: string, page: int}>|null
     */
    private function tabs(array $validated): ?array
    {
        $tabs = [];

        foreach (is_array($validated['tabs'] ?? null) ? $validated['tabs'] : [] as $tab) {
            if (filled($tab['title'] ?? null) && filled($tab['page'] ?? null)) {
                $tabs[] = ['title' => trim((string) $tab['title']), 'page' => (int) $tab['page']];
            }
        }

        usort($tabs, fn (array $a, array $b): int => $a['page'] <=> $b['page']);

        return $tabs === [] ? null : $tabs;
    }

    public function show(PdfDocument $pdfDocument): View
    {
        return view('pdf', [
            'pdfDocument' => $pdfDocument,
        ]);
    }

    public function file(PdfDocument $pdfDocument): BinaryFileResponse
    {
        $path = Storage::disk('local')->path($pdfDocument->path);

        abort_unless(is_file($path), 404);

        $response = response()->file($path, ['Content-Type' => 'application/pdf']);
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    public function thumbnail(PdfDocument $pdfDocument): BinaryFileResponse
    {
        $thumbnailPath = $pdfDocument->thumbnail_path;

        abort_if($thumbnailPath === null || $thumbnailPath === '', 404);

        $path = Storage::disk('local')->path($thumbnailPath);

        abort_unless(is_file($path), 404);

        // The URL carries a version (v=updated_at), so the browser may keep the image for a day.
        $response = response()->file($path);
        $response->headers->set('Cache-Control', 'private, max-age=86400');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
