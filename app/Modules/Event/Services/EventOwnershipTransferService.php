<?php

declare(strict_types=1);

namespace App\Modules\Event\Services;

use App\Contracts\EmailDelivery;
use App\Models\User;
use App\Modules\Event\Models\Event;
use App\Modules\Event\Models\EventOwnershipTransfer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class EventOwnershipTransferService
{
    public const EXPIRY_DAYS = 7;

    public function __construct(
        private readonly EventCommitteeAccess $committeeAccess,
    ) {}

    public function initiate(Event $event, User $actor, string $targetEmail, ?string $note = null): EventOwnershipTransfer
    {
        abort_unless($this->committeeAccess->owner($event, $actor), 403, 'Hanya pemilik event yang dapat mentransfer kepemilikan.');

        $normalizedEmail = strtolower(trim($targetEmail));
        $cleanNote = $note !== null && trim($note) !== '' ? trim($note) : null;

        return DB::transaction(function () use ($event, $actor, $normalizedEmail, $cleanNote): EventOwnershipTransfer {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            $this->expireStaleForEvent($lockedEvent);

            if (EventOwnershipTransfer::where('event_id', $lockedEvent->id)
                ->where('status', EventOwnershipTransfer::STATUS_PENDING)
                ->exists()) {
                throw ValidationException::withMessages([
                    'target_email' => 'Masih ada permintaan transfer kepemilikan yang menunggu persetujuan. Batalkan terlebih dahulu sebelum membuat permintaan baru.',
                ]);
            }

            $recipient = User::query()
                ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                ->first();

            if (! $recipient) {
                throw ValidationException::withMessages([
                    'target_email' => 'Akun dengan alamat email tersebut tidak ditemukan di ActStation.',
                ]);
            }

            if (! $recipient->is_active) {
                throw ValidationException::withMessages([
                    'target_email' => 'Akun penerima sedang tidak aktif dan tidak dapat menerima kepemilikan event.',
                ]);
            }

            if ((int) $recipient->id === (int) $lockedEvent->user_id) {
                throw ValidationException::withMessages([
                    'target_email' => 'Pengguna tersebut sudah menjadi pemilik event ini.',
                ]);
            }

            $transfer = EventOwnershipTransfer::create([
                'event_id' => $lockedEvent->id,
                'from_user_id' => $lockedEvent->user_id,
                'to_user_id' => $recipient->id,
                'initiated_by' => $actor->id,
                'token' => Str::random(48),
                'status' => EventOwnershipTransfer::STATUS_PENDING,
                'note' => $cleanNote,
                'expires_at' => now()->addDays(self::EXPIRY_DAYS),
            ]);

            $transfer->load(['event', 'fromUser', 'toUser', 'initiator']);

            DB::afterCommit(function () use ($transfer, $lockedEvent, $recipient): void {
                $this->sendSafely([
                    'recipient_user_id' => $recipient->id,
                    'recipient_email' => $recipient->email,
                    'recipient_name' => $recipient->name,
                    'subject' => 'Permintaan Transfer Kepemilikan Event: '.$lockedEvent->title,
                    'body' => 'Anda menerima permintaan penyerahan kepemilikan event "'.$lockedEvent->title.'" dari '.($transfer->fromUser?->name ?? 'Pemilik Event').'. Kepemilikan baru akan berpindah setelah Anda meninjau dan menyetujuinya sebelum '.$transfer->expires_at->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB.',
                    'action_url' => route('panel.event-ownership-transfers.show', $transfer->token),
                    'action_label' => 'Tinjau & Konfirmasi Transfer',
                    'type' => 'event_ownership_transfer_requested',
                ]);
            });

            return $transfer;
        });
    }

    public function cancel(Event $event, EventOwnershipTransfer $transfer, User $actor): EventOwnershipTransfer
    {
        abort_unless($this->committeeAccess->owner($event, $actor), 403, 'Hanya pemilik event yang dapat membatalkan transfer kepemilikan.');
        abort_if((int) $transfer->event_id !== (int) $event->id, 404);

        return DB::transaction(function () use ($event, $transfer): EventOwnershipTransfer {
            Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $transfer->refresh();

            if ($transfer->status !== EventOwnershipTransfer::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'transfer' => 'Permintaan transfer ini sudah tidak dalam status menunggu.',
                ]);
            }

            $transfer->update([
                'status' => EventOwnershipTransfer::STATUS_CANCELLED,
                'decided_at' => now(),
            ]);

            return $transfer->fresh(['event', 'fromUser', 'toUser', 'initiator']);
        });
    }

    public function accept(EventOwnershipTransfer $transfer, User $recipient, ?string $ip = null): EventOwnershipTransfer
    {
        abort_unless($recipient->is_active && (int) $transfer->to_user_id === (int) $recipient->id, 403, 'Anda tidak berwenang menanggapi permintaan transfer ini.');

        $error = null;
        $result = DB::transaction(function () use ($transfer, $recipient, $ip, &$error): EventOwnershipTransfer {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::whereKey($transfer->event_id)->lockForUpdate()->firstOrFail();
            $transfer->refresh();

            if ($transfer->status !== EventOwnershipTransfer::STATUS_PENDING) {
                $error = 'Permintaan transfer kepemilikan ini sudah diproses sebelumnya.';

                return $transfer;
            }

            if ($transfer->isExpired()) {
                $transfer->update([
                    'status' => EventOwnershipTransfer::STATUS_EXPIRED,
                    'decided_at' => now(),
                ]);
                $error = 'Permintaan transfer kepemilikan ini sudah kedaluwarsa. Minta pemilik event mengirim ulang.';

                return $transfer;
            }

            if ((int) $lockedEvent->user_id !== (int) $transfer->from_user_id) {
                $transfer->update([
                    'status' => EventOwnershipTransfer::STATUS_CANCELLED,
                    'decided_at' => now(),
                ]);
                $error = 'Kepemilikan event sudah berubah sebelum permintaan ini disetujui.';

                return $transfer;
            }

            Role::firstOrCreate(
                ['name' => 'organizer', 'guard_name' => 'web'],
                ['panel_access' => 'external']
            );
            if (! $recipient->hasRole('organizer')) {
                $recipient->assignRole('organizer');
            }

            $lockedEvent->update(['user_id' => $recipient->id]);

            $transfer->update([
                'status' => EventOwnershipTransfer::STATUS_ACCEPTED,
                'decided_at' => now(),
                'decided_ip' => $ip,
            ]);

            $transfer->load(['event', 'fromUser', 'toUser', 'initiator']);

            DB::afterCommit(function () use ($transfer, $lockedEvent, $recipient): void {
                if ($transfer->fromUser?->email) {
                    $this->sendSafely([
                        'recipient_user_id' => $transfer->fromUser->id,
                        'recipient_email' => $transfer->fromUser->email,
                        'recipient_name' => $transfer->fromUser->name,
                        'subject' => 'Kepemilikan Event Disetujui: '.$lockedEvent->title,
                        'body' => $recipient->name.' telah menyetujui transfer kepemilikan event "'.$lockedEvent->title.'". Kepemilikan penuh event kini telah berpindah ke akun penerima.',
                        'action_url' => route('panel.organizer.events.index'),
                        'action_label' => 'Buka Daftar Event Saya',
                        'type' => 'event_ownership_transfer_accepted',
                    ]);
                }
            });

            return $transfer;
        });

        if ($error !== null) {
            throw ValidationException::withMessages(['transfer' => $error]);
        }

        return $result;
    }

    public function reject(EventOwnershipTransfer $transfer, User $recipient, ?string $ip = null): EventOwnershipTransfer
    {
        abort_unless($recipient->is_active && (int) $transfer->to_user_id === (int) $recipient->id, 403, 'Anda tidak berwenang menanggapi permintaan transfer ini.');

        $error = null;
        $result = DB::transaction(function () use ($transfer, $ip, &$error): EventOwnershipTransfer {
            Event::whereKey($transfer->event_id)->lockForUpdate()->firstOrFail();
            $transfer->refresh();

            if ($transfer->status !== EventOwnershipTransfer::STATUS_PENDING) {
                $error = 'Permintaan transfer kepemilikan ini sudah diproses sebelumnya.';

                return $transfer;
            }

            if ($transfer->isExpired()) {
                $transfer->update([
                    'status' => EventOwnershipTransfer::STATUS_EXPIRED,
                    'decided_at' => now(),
                ]);
                $error = 'Permintaan transfer kepemilikan ini sudah kedaluwarsa.';

                return $transfer;
            }

            $transfer->update([
                'status' => EventOwnershipTransfer::STATUS_REJECTED,
                'decided_at' => now(),
                'decided_ip' => $ip,
            ]);

            return $transfer->fresh(['event', 'fromUser', 'toUser', 'initiator']);
        });

        if ($error !== null) {
            throw ValidationException::withMessages(['transfer' => $error]);
        }

        return $result;
    }

    /**
     * @return Collection<int, EventOwnershipTransfer>
     */
    public function historyForEvent(Event $event): Collection
    {
        $this->expireStaleForEvent($event);

        return EventOwnershipTransfer::query()
            ->with(['fromUser:id,name,email', 'toUser:id,name,email', 'initiator:id,name,email'])
            ->where('event_id', $event->id)
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, EventOwnershipTransfer>
     */
    public function pendingIncomingForUser(User $user): Collection
    {
        return EventOwnershipTransfer::query()
            ->with(['event:id,title,slug', 'fromUser:id,name,email'])
            ->where('to_user_id', $user->id)
            ->where('status', EventOwnershipTransfer::STATUS_PENDING)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->get();
    }

    private function expireStaleForEvent(Event $event): void
    {
        EventOwnershipTransfer::query()
            ->where('event_id', $event->id)
            ->where('status', EventOwnershipTransfer::STATUS_PENDING)
            ->where('expires_at', '<=', now())
            ->update([
                'status' => EventOwnershipTransfer::STATUS_EXPIRED,
                'decided_at' => now(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function sendSafely(array $message): void
    {
        try {
            app(EmailDelivery::class)->send($message);
        } catch (\Throwable $exception) {
            Log::warning('Gagal mengirim email notifikasi transfer kepemilikan event.', [
                'type' => $message['type'] ?? null,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
