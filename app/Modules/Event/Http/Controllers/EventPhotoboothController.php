<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Event\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EventPhotoboothController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_active, 403);

        return view('panel.photobooth.index', [
            'events' => Event::query()->where('user_id', $request->user()->id)
                ->whereIn('status', Event::PHOTOBOOTH_PUBLIC_STATUSES)
                ->latest('starts_at')->latest('id')->paginate(12),
        ]);
    }

    public function demo(Request $request): Response
    {
        abort_unless($request->user()->is_active, 403);

        return $this->booth(null);
    }

    public function enable(Request $request, int $event): RedirectResponse
    {
        return $this->setEnabled($request, $event, true);
    }

    public function disable(Request $request, int $event): RedirectResponse
    {
        return $this->setEnabled($request, $event, false);
    }

    public function show(string $slug): Response
    {
        $event = Event::query()->where('slug', $slug)->where('photobooth_enabled', true)
            ->whereIn('status', Event::PHOTOBOOTH_PUBLIC_STATUSES)->with('sportCategory')->firstOrFail();

        return $this->booth($event);
    }

    private function setEnabled(Request $request, int $eventId, bool $enabled): RedirectResponse
    {
        abort_unless($request->user()->is_active, 403);

        DB::transaction(function () use ($request, $eventId, $enabled): void {
            $event = Event::query()->where('user_id', $request->user()->id)
                ->when($enabled, fn ($query) => $query->whereIn('status', Event::PHOTOBOOTH_PUBLIC_STATUSES))
                ->lockForUpdate()->findOrFail($eventId);
            $event->photobooth_enabled = $enabled;
            $event->save();
        });

        return redirect()->route('panel.photobooth.index')->with('success', $enabled
            ? 'Photobooth aktif. Link publik siap dibagikan.'
            : 'Photobooth dinonaktifkan. Link publik tidak lagi tersedia.');
    }

    private function booth(?Event $event): Response
    {
        return response()->view('public.events.photobooth', [
            'event' => $event,
            'eventUrl' => $event ? route('events.show', $event->slug) : null,
            'resultsUrl' => $event ? route('events.results', $event->slug) : null,
        ], 200, [
            'Cache-Control' => 'private, no-store',
            'Permissions-Policy' => 'camera=(self), microphone=()',
            'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' blob: data:; media-src 'self' blob:; connect-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
        ]);
    }
}
