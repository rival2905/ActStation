<?php

declare(strict_types=1);

use App\Modules\Content\Http\Controllers\Panel\SoundboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'EnsurePanelAccess'])->prefix('soundboard')->name('soundboard.')->group(function (): void {
    Route::get('/', [SoundboardController::class, 'index'])->name('index');
    Route::post('playlists', [SoundboardController::class, 'storePlaylist'])->name('playlists.store');
    Route::put('playlists/{playlist}', [SoundboardController::class, 'updatePlaylist'])->name('playlists.update');
    Route::delete('playlists/{playlist}', [SoundboardController::class, 'destroyPlaylist'])->name('playlists.destroy');
    Route::post('playlists/{playlist}/tracks', [SoundboardController::class, 'attachTrack'])->name('playlists.tracks.attach');
    Route::delete('playlists/{playlist}/tracks/{track}', [SoundboardController::class, 'detachTrack'])->name('playlists.tracks.detach');
    Route::post('playlists/{playlist}/usage', [SoundboardController::class, 'recordUsage'])->middleware('throttle:60,1')->name('playlists.usage');
});
