<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Services;

use App\Contracts\EmailDelivery;
use App\Models\User;
use App\Modules\Wedding\Models\Wedding;
use App\Modules\Wedding\Models\WeddingItem;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WeddingOperations
{
    public static function settings(): object
    {
        return DB::table('wedding_settings')->find(1);
    }

    public static function manage(array $v): void
    {
        if ($v['action'] === 'settings') {
            DB::table('wedding_settings')->where('id', 1)->update(Arr::except($v, 'action') + ['updated_at' => now()]);
            WeddingAccess::log('Pengaturan Wedding diperbarui');
        } else {
            WeddingAccess::check((bool) DB::table('wedding_tickets')->where('id', $v['id'])->whereNull('reply')->update(['reply' => $v['reply'], 'updated_at' => now()]), 'Tiket sudah dijawab.');
            WeddingAccess::log('Tiket dijawab #'.$v['id']);
        }
    }

    public static function ticket(Wedding $w, object $m, array $v): void
    {
        abort_unless($m->role === 'owner', 403);
        DB::table('wedding_tickets')->insert(['wedding_id' => $w->id, 'message' => $v['message'], 'created_at' => now(), 'updated_at' => now()]);
    }

    public function remind(EmailDelivery $mail): int
    {
        if (! Schema::hasTable('wedding_settings') || ! self::settings()->reminders) {
            return 0;
        }
        $submitted = 0;
        $events = Wedding::whereNull('archived_at')->whereIn('status', ['planning', 'ready'])->where('details->reminders', true)->lazyById();
        foreach ($events as $w) {
            $date = today($w->details['zone'])->toDateString();
            $owner = User::where('is_active', true)->whereNotNull('email_verified_at')->find($w->owner_id);
            if (! $owner) {
                continue;
            }
            $due = WeddingItem::whereWeddingId($w->id)->whereIn('kind', ['task', 'document'])->where('data->date', $date)->where('data->status', '!=', 'Selesai')->count();
            if (! $due) {
                continue;
            }
            $key = ['wedding_id' => $w->id, 'day' => $date];
            if (! DB::table('wedding_reminders')->insertOrIgnore($key + ['created_at' => now(), 'updated_at' => now()])) {
                continue;
            }
            try {
                $mail->send(['recipient_user_id' => $owner->id, 'recipient_email' => $owner->email, 'type' => 'information', 'subject' => 'Pengingat Wedding Planner',
                    'body' => "<p style=\"font-family:Arial;color:#344050\">Ada $due tugas atau dokumen yang jatuh tempo hari ini. Silakan periksa agenda Anda di ActStation.</p>",
                    'action_label' => 'Buka pernikahan', 'action_url' => route('panel.weddings', $w->id)]);
                $status = 'submitted';
                $submitted++;
            } catch (\Throwable) {
                $status = 'unknown';
            }
            DB::table('wedding_reminders')->where($key)->update(['status' => $status, 'updated_at' => now()]);
        }

        return $submitted;
    }
}
