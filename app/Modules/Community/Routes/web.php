<?php

declare(strict_types=1);

use App\Modules\Community\Http\Controllers\CommunityLinkMediaController;
use App\Modules\Community\Http\Controllers\CommunityLinkPublicController;
use App\Modules\Community\Http\Controllers\Panel\ShortLinkController;
use App\Modules\Community\Http\Controllers\Public\CoachInvitationController;
use App\Modules\Community\Http\Controllers\Public\InvitationController;
use App\Modules\Community\Models\ShortLink;
use Illuminate\Support\Facades\Route;

Route::get('s/{code}', [ShortLinkController::class, 'follow'])->where('code', ShortLink::CODE_PATTERN)->middleware('throttle:120,1,short-links-public:')->name('short-links.follow');

Route::get('c/{handle}/avatar/{asset}', [CommunityLinkMediaController::class, 'avatar'])->where('handle', '[a-z0-9-]+')->whereUuid('asset')->middleware('throttle:120,1')->name('community-links.avatar');

Route::get('c/{handle}/model/{asset}', [CommunityLinkMediaController::class, 'model'])->where('handle', '[a-z0-9-]+')->whereUuid('asset')->middleware('throttle:120,1')->name('community-links.model');

Route::get('c/{handle}', [CommunityLinkPublicController::class, 'show'])->where('handle', '[a-z0-9-]+')->middleware('throttle:120,1')->name('community-links.show');
Route::get('c/{handle}/r/{linkId}', [CommunityLinkPublicController::class, 'click'])->where('handle', '[a-z0-9-]+')->whereUuid('linkId')->middleware('throttle:120,1')->name('community-links.click');

Route::middleware('throttle:10,1')->group(function (): void {
    Route::get('invite/{token}', [InvitationController::class, 'show'])->name('invitations.public.show');
    Route::get('invite/{token}/login', [InvitationController::class, 'login'])->name('invitations.public.login');
    Route::post('invite/{token}', [InvitationController::class, 'submit'])->name('invitations.public.submit');
    Route::post('invite/{token}/check', [InvitationController::class, 'check'])->name('invitations.public.check');
    Route::post('invite/{token}/join', [InvitationController::class, 'join'])
        ->middleware('auth:web')
        ->name('invitations.public.join');

    Route::get('coach-invite/{token}', [CoachInvitationController::class, 'show'])->name('coach-invitations.public.show');
    Route::get('coach-invite/{token}/login', [CoachInvitationController::class, 'loginRedirect'])->name('coach-invitations.public.login');
    Route::post('coach-invite/{token}/join', [CoachInvitationController::class, 'join'])
        ->middleware('auth:web')
        ->name('coach-invitations.public.join');
    Route::post('coach-invite/{token}/register', [CoachInvitationController::class, 'registerAndJoin'])
        ->name('coach-invitations.public.register');
});
