<?php

use Illuminate\Support\Facades\Route;
use PrismCms\Http\Controllers\LaunchController;

Route::middleware('web')->group(function (): void {
    Route::get('/prism/preview/{token}', [LaunchController::class, 'preview'])->name('prism.preview');
    Route::get('/robots.txt', [LaunchController::class, 'robots'])->name('prism.robots');
    Route::get('/sitemap.xml', [LaunchController::class, 'sitemap'])->name('prism.sitemap');
});
