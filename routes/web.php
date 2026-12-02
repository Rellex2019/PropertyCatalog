<?php

use App\Http\Controllers\LeadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\QRController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [PropertyController::class, 'home'])->name('home');
Route::get('/sitemap.xml', [PropertyController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', function () {
    $sitemap = url('/sitemap.xml');
    $content = implode("\n", [
        'User-agent: *',
        'Allow: /',
        'Disallow: /dashboard',
        'Disallow: /profile',
        'Disallow: /login',
        'Disallow: /register',
        'Disallow: /password',
        'Disallow: /verify-email',
        'Disallow: /qr/',
        '',
        'Sitemap: '.$sitemap,
        '',
    ]);

    return response($content, 200)
        ->header('Content-Type', 'text/plain; charset=UTF-8')
        ->header('Cache-Control', 'public, max-age=3600');
})->name('robots');

Route::get('/privacy', fn () => Inertia::render('Legal/Privacy'))->name('privacy');
Route::get('/cookies', fn () => Inertia::render('Legal/Cookies'))->name('cookies');
Route::post('/leads', [LeadController::class, 'store'])->middleware('throttle:6,1')->name('leads.store');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/catalog', [PropertyController::class, 'index'])->name('catalog.index');
Route::get('/catalog/search', [PropertyController::class, 'search'])->name('catalog.search');
Route::get('/catalog/{property}', [PropertyController::class, 'show'])->name('catalog.show');

Route::post('/qr/generate', [QRController::class, 'generate'])->name('qr.generate');
Route::get('/qr/download', [QRController::class, 'download'])->name('qr.download');
Route::post('/qr/download-with-logo', [QRController::class, 'downloadWithLogo'])->name('qr.download-with-logo');
Route::get('/qr/inline', [QRController::class, 'inline'])->name('qr.inline');

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
