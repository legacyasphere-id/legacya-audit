<?php

use App\Http\Controllers\Api\V1\AdminAuthController;
use App\Http\Controllers\Api\V1\AdminLeadController;
use App\Http\Controllers\Api\V1\AuditController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/audits', [AuditController::class, 'store'])
        ->middleware('throttle:audit-submit');

    Route::get('/audits/{publicId}', [AuditController::class, 'show'])
        ->whereUlid('publicId');

    Route::post('/audits/{publicId}/unlock', [AuditController::class, 'unlock'])
        ->whereUlid('publicId')
        ->middleware('throttle:audit-unlock');

    Route::get('/audits/{publicId}/pdf', [AuditController::class, 'pdf'])
        ->whereUlid('publicId');

    Route::post('/admin/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:admin-login');

    Route::middleware('auth:sanctum')->prefix('admin')->group(function (): void {
        Route::post('/logout', [AdminAuthController::class, 'logout']);
        Route::get('/leads', [AdminLeadController::class, 'index']);
    });
});
