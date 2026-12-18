<?php

use Illuminate\Support\Facades\Route;
use PrismCms\Http\Controllers\GoogleSignInController;

Route::middleware('web')->prefix('prism/auth/google')->group(function (): void {
    Route::get('/', [GoogleSignInController::class, 'redirect'])->name('prism.auth.google');
    Route::get('callback', [GoogleSignInController::class, 'callback'])->name('prism.auth.google.callback');
});
