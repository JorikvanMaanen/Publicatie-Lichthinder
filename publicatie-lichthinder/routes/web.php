<?php

use App\Http\Controllers\Admin\AccountApprovalController;
use App\Http\Controllers\Admin\UsageAnalyticsController;
use App\Http\Controllers\Auth\RegistrationVerificationController;
use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('register', [RegistrationVerificationController::class, 'create'])
        ->name('register');
    Route::post('register', [RegistrationVerificationController::class, 'sendCode'])
        ->middleware('throttle:registration-send')
        ->name('register.store');
    Route::get('register/verify', [RegistrationVerificationController::class, 'show'])
        ->name('register.verify');
    Route::post('register/verify', [RegistrationVerificationController::class, 'verify'])
        ->middleware('throttle:registration-verify')
        ->name('register.verify.submit');
    Route::post('register/verify/resend', [RegistrationVerificationController::class, 'resend'])
        ->middleware('throttle:registration-resend')
        ->name('register.verify.resend');
});

Route::get('account-created', function () {
    return view('layouts.auth.account-created');
})->name('auth.account-created');

Route::middleware(['auth', 'can:manage-users', 'signed'])->group(function () {
    Route::get('admin/users/{user}/approval/{status}', [AccountApprovalController::class, 'confirm'])
        ->whereIn('status', ['approved', 'rejected'])
        ->name('admin.users.approval.confirm');
    Route::post('admin/users/{user}/approval/{status}', [AccountApprovalController::class, 'update'])
        ->whereIn('status', ['approved', 'rejected'])
        ->name('admin.users.approval.update');
});

Route::middleware(['auth', 'approved', 'track-usage'])->group(function () {
    Route::get('home', [PdfController::class, 'home'])->name('home');
    Route::middleware('can:manage-users')->group(function () {
        Route::get('add-pdf', [PdfController::class, 'create'])->name('add-pdf');
        Route::post('pdfs', [PdfController::class, 'store'])->name('pdfs.store');
        Route::get('pdfs/{pdfDocument}/edit', [PdfController::class, 'edit'])->name('pdfs.edit');
        Route::put('pdfs/{pdfDocument}', [PdfController::class, 'update'])->name('pdfs.update');
        Route::delete('pdfs/{pdfDocument}/thumbnail', [PdfController::class, 'removeThumbnail'])->name('pdfs.thumbnail.destroy');
        Route::delete('pdfs/{pdfDocument}', [PdfController::class, 'destroy'])->name('pdfs.destroy');
    });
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
    Route::get('admin/usage', UsageAnalyticsController::class)
        ->middleware('can:manage-users')
        ->name('admin.usage');
});

require __DIR__.'/settings.php';
