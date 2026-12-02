<?php

declare(strict_types=1);

use App\Modules\Continent\Http\Controllers\ContinentRecapController;
use Illuminate\Support\Facades\Route;

Route::prefix('continent')->name('continent.')->middleware('permission:setting.update')->group(function (): void {
    Route::get('/', [ContinentRecapController::class, 'index'])->name('index');
    Route::put('/', [ContinentRecapController::class, 'update'])->middleware('throttle:30,1')->name('update');
    Route::put('/audience', [ContinentRecapController::class, 'updateAudience'])->middleware('throttle:30,1')->name('audience.update');
});
