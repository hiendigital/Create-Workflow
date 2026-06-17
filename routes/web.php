<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

// ---------------------------------------------------------------------------
// Guest (authentication)
// ---------------------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    // Social login (Google / Facebook)
    Route::get('/auth/{provider}', [SocialAuthController::class, 'redirect'])->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('social.callback');
});

// ---------------------------------------------------------------------------
// Authenticated
// ---------------------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Deposit / top-up
    Route::get('/deposit', [DepositController::class, 'index'])->name('deposit');
    Route::post('/deposit', [DepositController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('deposit.store');
    Route::get('/deposit/{transaction}/status', [DepositController::class, 'status'])->name('deposit.status');

    // Workflow generation
    Route::get('/generate', [WorkflowController::class, 'index'])->name('workflow.index');
    Route::post('/workflows/analyze', [WorkflowController::class, 'analyze'])
        ->middleware('throttle:30,1')
        ->name('workflow.analyze');
    Route::post('/workflows/generate', [WorkflowController::class, 'generate'])
        ->middleware('throttle:20,1')
        ->name('workflow.generate');
    Route::get('/workflows/{workflow}/download', [WorkflowController::class, 'download'])->name('workflow.download');
});
