<?php

declare(strict_types=1);

use App\Modules\Wedding\Http\Controllers\WeddingController;
use Illuminate\Support\Facades\Route;

Route::controller(WeddingController::class)->group(function () {
    Route::middleware(['auth', 'internal', 'permission:wedding.manage'])->get('admin/weddings', 'workspace')->name('admin.weddings');
    Route::middleware(['auth', 'panel.access'])->get('panel/weddings/{wedding?}', 'workspace')->whereUuid('wedding')->name('panel.weddings');
    Route::prefix('api/v1/weddings')->middleware(['auth:sanctum', 'throttle:240,1'])->group(function () {
        Route::middleware(['internal', 'permission:wedding.manage'])->group(function () {
            Route::get('admin', 'admin');
            Route::post('admin', 'manage');
        });
        Route::middleware(['panel.access', 'role:member|community_manager|organizer|participant|athlete|superadmin'])->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::post('business', 'business');
            Route::get('{wedding}', 'show')->whereUuid('wedding');
            Route::post('{wedding}', 'update')->whereUuid('wedding');
            Route::get('{wedding}/files/{item}', 'download')->whereUuid('wedding')->whereNumber('item');
            Route::get('{wedding}/products/{item}/{slot}', 'product')->whereUuid('wedding')->whereNumber('item')->whereIn('slot', ['url', 'alternative']);
        });
    });
    Route::get('w/{slug}/{pass?}', 'invitation')->middleware('throttle:100,1')->name('wedding.invitation');
    Route::post('w/{slug}/{pass}', 'rsvp')->middleware('throttle:15,1')->name('wedding.rsvp');
});
