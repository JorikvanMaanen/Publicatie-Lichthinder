<?php

use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('account-created', function () {
    return view('layouts.auth.account-created');
})->name('auth.account-created');

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('home', [PdfController::class, 'home'])->name('home');
    Route::get('add-pdf', [PdfController::class, 'create'])->name('add-pdf');
    Route::post('pdfs', [PdfController::class, 'store'])->name('pdfs.store');
    Route::get('pdfs/{pdfDocument}', [PdfController::class, 'show'])->name('pdfs.show');
    Route::get('pdfs/{pdfDocument}/file', [PdfController::class, 'file'])->name('pdfs.file');
    Route::get('pdfs/{pdfDocument}/thumbnail', [PdfController::class, 'thumbnail'])->name('pdfs.thumbnail');
    Route::view('vieuw/richtlijn', 'richtlijn')->name('richtlijn');
    Route::get('vieuw/richtlijn/pdf', function () {
        $path = storage_path('pdf/richtlijn.pdf');

        abort_unless(is_file($path), 404);

        $response = response()->file($path, ['Content-Type' => 'application/pdf']);
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    })->name('richtlijn.pdf');
    Route::view('admin/users', 'admin.users')
        ->middleware('can:manage-users')
        ->name('admin.users');
});

require __DIR__.'/settings.php';
