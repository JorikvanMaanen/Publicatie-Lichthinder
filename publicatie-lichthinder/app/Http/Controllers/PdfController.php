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
            'page_names' => ['nullable', 'array'],
            'page_names.*' => ['nullable', 'string', 'max:255'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'thumbnail' => ['nullable', 'file', 'mimes:png', 'max:2048'],
        ], [
            'pdf.uploaded' => 'De PDF is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
            'cover.uploaded' => 'De voorpagina-afbeelding is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
            'thumbnail.uploaded' => 'De voorpagina-afbeelding is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
        ]);

        $path = $validated['pdf']->store('pdfs', 'local');
        $thumbnail = $validated['cover'] ?? $validated['thumbnail'] ?? null;
        $thumbnailPath = $thumbnail?->store('pdf-thumbnails', 'local');

        if ($path === false || ($thumbnail !== null && $thumbnailPath === false)) {
            throw new \RuntimeException('The PDF or its thumbnail could not be stored.');
        }

        PdfDocument::query()->create([
            'name' => $validated['name'],
            'path' => $path,
            'thumbnail_path' => $thumbnailPath,
            'page_names' => $validated['page_names'] ?? [],
        ]);

        return redirect()->route('home')->with('status', 'PDF toegevoegd.');
    }

    public function update(Request $request, PdfDocument $pdfDocument): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'pdf' => ['nullable', 'file', 'mimes:pdf'],
            'page_names' => ['nullable', 'array'],
            'page_names.*' => ['nullable', 'string', 'max:255'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'thumbnail' => ['nullable', 'file', 'mimes:png', 'max:2048'],
        ], [
            'pdf.uploaded' => 'De PDF is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
            'cover.uploaded' => 'De voorpagina-afbeelding is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
            'thumbnail.uploaded' => 'De voorpagina-afbeelding is niet volledig ontvangen. De uploadlimiet van PHP is waarschijnlijk overschreden. Verhoog upload_max_filesize in de actieve php.ini en herstart de PHP-server.',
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
            'page_names' => $validated['page_names'] ?? $pdfDocument->page_names ?? [],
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

        if ($paths !== [] && ! Storage::disk('local')->delete($paths)) {
            throw new \RuntimeException('The PDF or its cover could not be deleted.');
        }

        $pdfDocument->delete();

        return redirect()->route('home')->with('status', 'PDF verwijderd.');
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
        abort_unless($pdfDocument->thumbnail_path, 404);

        $path = Storage::disk('local')->path($pdfDocument->thumbnail_path);

        abort_unless(is_file($path), 404);

        $response = response()->file($path);
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
