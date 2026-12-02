<?php

declare(strict_types=1);

use App\Http\Middleware\AgentOfficeGateway;
use App\Modules\Continent\Http\Controllers\ContinentRecapController;
use Illuminate\Support\Facades\Route;

Route::get('/continent', [ContinentRecapController::class, 'page'])->name('continent.recap');
Route::get('/api/v1/continent/recap', [ContinentRecapController::class, 'show'])->name('continent.recap.api');
Route::post('/api/v1/internal/agent-office/continent/recap', [ContinentRecapController::class, 'publish'])
    ->middleware(AgentOfficeGateway::class)->defaults('continent_recap', true)->name('agent-office.continent.recap');
Route::post('/api/v1/internal/agent-office/continent/audience', [ContinentRecapController::class, 'publishAudience'])
    ->middleware(AgentOfficeGateway::class)->defaults('continent_audience', true)->name('agent-office.continent.audience');
