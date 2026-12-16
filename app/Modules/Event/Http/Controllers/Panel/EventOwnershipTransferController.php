<?php

declare(strict_types=1);

namespace App\Modules\Event\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Modules\Event\Http\Requests\InitiateEventOwnershipTransferRequest;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventOwnershipTransfer;
use App\Modules\Event\Services\EventOwnershipTransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventOwnershipTransferController extends Controller
{
    public function __construct(
        private readonly EventOwnershipTransferService $transfers,
    ) {}

    public function store(InitiateEventOwnershipTransferRequest $request, Event $event): RedirectResponse
    {
        $transfer = $this->transfers->initiate(
            $event,
            $request->user(),
            (string) $request->validated('target_email'),
            $request->validated('note'),
        );

        return back()->with(
            'success',
            'Permintaan transfer kepemilikan dikirim ke '.$transfer->toUser?->name.' ('.$transfer->toUser?->email.'). Kepemilikan baru berpindah setelah penerima menyetujui.'
        );
    }

    public function cancel(Request $request, Event $event, EventOwnershipTransfer $transfer): RedirectResponse
    {
        $this->transfers->cancel($event, $transfer, $request->user());

        return back()->with('success', 'Permintaan transfer kepemilikan event dibatalkan.');
    }

    public function show(Request $request, string $token): View
    {
        $transfer = EventOwnershipTransfer::query()
            ->with(['event.sportCategory', 'event.venue', 'fromUser:id,name,email', 'toUser:id,name,email', 'initiator:id,name,email'])
            ->where('token', $token)
            ->firstOrFail();

        $user = $request->user();
        $isParticipant = $user && (
            (int) $transfer->to_user_id === (int) $user->id
            || (int) $transfer->from_user_id === (int) $user->id
            || (int) $transfer->initiated_by === (int) $user->id
            || $user->hasRole('superadmin')
        );
        abort_unless($isParticipant, 403, 'Anda tidak berwenang melihat permintaan transfer ini.');

        return view('panel.events.ownership-transfer', [
            'transfer' => $transfer,
            'isRecipient' => (int) $transfer->to_user_id === (int) $user->id,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $transfer = EventOwnershipTransfer::where('token', $token)->firstOrFail();
        $accepted = $this->transfers->accept($transfer, $request->user(), $request->ip());

        return redirect()
            ->route('panel.organizer.events.manage', $accepted->event_id)
            ->with('success', 'Kepemilikan event "'.$accepted->event?->title.'" berhasil diterima. Anda kini menjadi pemilik penuh event ini.');
    }

    public function reject(Request $request, string $token): RedirectResponse
    {
        $transfer = EventOwnershipTransfer::where('token', $token)->firstOrFail();
        $this->transfers->reject($transfer, $request->user(), $request->ip());

        return redirect()
            ->route('panel.event-ownership-transfers.show', $transfer->token)
            ->with('success', 'Permintaan transfer kepemilikan event telah ditolak.');
    }
}
