<?php

declare(strict_types=1);

use App\Http\Middleware\AgentOfficeGateway;
use App\Http\Middleware\EnsureInternalRole;
use App\Http\Middleware\EnsureOrganizerEventOwner;
use App\Modules\Communication\Exceptions\AssistantUnavailable;
use App\Modules\Community\Http\Middleware\EnsurePanelAccess;
use App\Modules\Community\Models\CommunityLinkPage;
use App\Modules\Scoreboard\Exceptions\ScoreboardConflict;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->group(app_path('Modules/Scoreboard/Routes/api.php'));
            Route::middleware('web')->group(app_path('Modules/Wedding/Routes/api.php'));
            Route::middleware('web')->group(app_path('Modules/Event/Routes/activities.php'));
            Route::middleware('web')->group(app_path('Modules/Event/Routes/questions.php'));
            Route::middleware('web')->group(app_path('Modules/Event/Routes/activity_payment.php'));
            Route::prefix('api/v1/internal/agent-office')
                ->middleware(AgentOfficeGateway::class)
                ->group(app_path('Modules/Report/Routes/api.php'));
            Route::prefix('api/v1/internal/agent-office/social-relay')
                ->middleware(AgentOfficeGateway::class)
                ->group(app_path('Modules/Communication/Routes/social_relay.php'));
            Route::group([], app_path('Modules/Continent/Routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/admin.php'));

            Route::middleware(['web', 'auth', 'internal'])
                ->prefix('admin')
                ->name('admin.')
                ->group(function (): void {
                    require app_path('Modules/MasterData/Routes/admin.php');
                    require app_path('Modules/Settings/Routes/admin.php');
                    require app_path('Modules/Content/Routes/admin.php');
                    require app_path('Modules/Community/Routes/admin.php');
                    require app_path('Modules/Event/Routes/admin.php');
                    require app_path('Modules/Ticketing/Routes/admin.php');
                    require app_path('Modules/Payment/Routes/admin.php');
                    require app_path('Modules/Marketplace/Routes/admin.php');
                    require app_path('Modules/Report/Routes/admin.php');
                    require app_path('Modules/Communication/Routes/admin.php');
                    require app_path('Modules/Continent/Routes/admin.php');
                });

            Route::middleware('web')
                ->group(app_path('Modules/Community/Routes/web.php'));

            Route::middleware('web')
                ->group(app_path('Modules/Communication/Routes/web.php'));

            Route::middleware('web')
                ->group(app_path('Modules/Communication/Routes/api.php'));

            Route::middleware('web')
                ->prefix('panel')
                ->name('panel.')
                ->group(function (): void {
                    require app_path('Modules/Community/Routes/panel.php');
                    require app_path('Modules/MasterData/Routes/panel.php');
                    require app_path('Modules/Scoreboard/Routes/panel.php');
                    require app_path('Modules/Content/Routes/panel.php');
                    if (file_exists(app_path('Modules/Event/Routes/panel.php'))) {
                        require app_path('Modules/Event/Routes/panel.php');
                    }
                });
        },
    )
    ->withCommands([
        __DIR__.'/../app/Modules/Community/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'internal' => EnsureInternalRole::class,
            'organizer.event' => EnsureOrganizerEventOwner::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'EnsurePanelAccess' => EnsurePanelAccess::class,
            'panel.access' => EnsurePanelAccess::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('panel/*') ? (Route::has('panel.login') ? route('panel.login') : route('admin.login')) : route('admin.login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->getPanelHomeRoute() ?? route('landing'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ScoreboardConflict $e, Request $request) {
            return response()->json(['message' => $e->getMessage(), 'errors' => ['revision' => [$e->getMessage()]]], 409);
        });
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'otp', 'cf-turnstile-response', 'contact_website', 'shot_id', 'shot_aim', 'rotation_id', 'rotation_answer']);
        $exceptions->render(function (AssistantUnavailable $e, Request $request) {
            return response()->json([
                'message' => $e->publicMessage(),
                'code' => $e->reason,
                'errors' => ['assistant' => [$e->publicMessage()]],
            ], 503);
        });
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 409 || $request->expectsJson() || ! $request->routeIs('panel.community-links.*') || $request->isMethodSafe()) {
                return null;
            }
            $page = $request->route('page');
            if (! $page instanceof CommunityLinkPage) {
                return null;
            }
            $response = redirect()->route('panel.community-links.edit', $page)->withErrors(['revision' => 'Halaman berubah sejak form dibuka. Isian belum disimpan; tinjau draft terbaru sebelum melanjutkan.']);
            if ($request->routeIs('panel.community-links.update')) {
                return $response->withInput(array_merge($request->except(['_token', '_method']), [
                    'categories' => $request->input('categories', []),
                    'links' => $request->input('links', []),
                    'socials' => $request->input('socials', []),
                ]))->with('link_page_conflict', $page->id);
            }

            return $response->with('warning', 'Aksi belum dijalankan. Pilih ulang berkas jika sedang mengunggah gambar.');
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('admin/events/*/scheduler/api/*') || $request->is('panel/organizer/events/*/scheduler/api/*') || $request->is('admin/events/*/tournament/*') || $request->expectsJson(),
        );

        $exceptions->render(function (InvalidArgumentException $e, Request $request) {
            if ($request->is('admin/events/*/scheduler/api/*') || $request->is('panel/organizer/events/*/scheduler/api/*') || $request->is('admin/events/*/tournament/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => ['error' => [$e->getMessage()]],
                ], 422);
            }
        });

        $exceptions->render(function (LogicException $e, Request $request) {
            if ($request->is('admin/events/*/scheduler/api/*') || $request->is('panel/organizer/events/*/scheduler/api/*') || $request->is('admin/events/*/tournament/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => ['error' => [$e->getMessage()]],
                ], 422);
            }
        });
    })->create();
