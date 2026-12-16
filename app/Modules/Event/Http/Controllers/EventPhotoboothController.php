<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Event\Http\Requests\StudioSettingsRequest;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Services\PhotoboothStudio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class EventPhotoboothController extends Controller
{
    public function __construct(private readonly PhotoboothStudio $studio) {}

    public function index(Request $request): View
    {
        return view('panel.photobooth.index', [
            'events' => $this->studio->events($request->user()),
            'configurable' => $this->studio->configurable(),
        ]);
    }

    public function settings(Request $request, int $event): View
    {
        $ownerEvent = $this->studio->owned($request->user(), $event);
        abort_unless($this->studio->configurable(), 503, 'Pembaruan penyimpanan Studio belum tersedia.');

        return view('panel.photobooth.settings', [
            'event' => $ownerEvent,
            'design' => $this->studio->design($ownerEvent),
            'catalog' => $this->studio->catalog(),
        ]);
    }

    public function update(StudioSettingsRequest $request, int $event): RedirectResponse
    {
        $this->studio->update($request->user(), $event, $request->validated());

        return redirect()->route('panel.photobooth.settings', $event)->with('success', 'Desain Studio disimpan.');
    }

    public function preview(Request $request, int $event): Response
    {
        return $this->booth($this->studio->owned($request->user(), $event), preview: true);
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

    public function show(Request $request, string $slug): Response
    {
        return $this->booth($this->studio->open($slug, $request->isMethod('GET')));
    }

    private function setEnabled(Request $request, int $eventId, bool $enabled): RedirectResponse
    {
        $this->studio->toggle($request->user(), $eventId, $enabled);

        return redirect()->route('panel.photobooth.index')->with('success', $enabled
            ? 'Photobooth aktif sesuai jadwal.'
            : 'Photobooth dinonaktifkan. Link publik tidak lagi tersedia.');
    }

    private function booth(?Event $event, bool $preview = false): Response
    {
        return response()->view('public.events.photobooth', [
            'event' => $event,
            'studio' => $this->studio->design($event, $preview),
            'eventUrl' => $event ? route('events.show', $event->slug) : null,
            'resultsUrl' => $event ? route('events.results', $event->slug) : null,
        ], 200, [
            'Cache-Control' => 'private, no-store',
            'Permissions-Policy' => 'camera=(self), microphone=()',
            'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'wasm-unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' blob: data:; media-src 'self' blob:; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
        ]);
    }
}
