<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Services;

use App\Models\User;
use App\Modules\Wedding\Models\Wedding;
use App\Modules\Wedding\Models\WeddingInquiry;
use App\Modules\Wedding\Models\WeddingItem;
use App\Modules\Wedding\Models\WeddingPartner;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class WeddingBusiness
{
    public function dashboard(User $u): array
    {
        $mine = WeddingPartner::whereUserId($u->id)->get();

        return ['mine' => $mine, 'directory' => WeddingPartner::whereStatus('approved')->get(['id', 'kind', 'name', 'data']),
            'leads' => WeddingInquiry::whereIn('partner_id', $mine->pluck('id'))->latest('updated_at')->get(['id', 'partner_id', 'date', 'message', 'offer', 'price', 'status']),
            'businessFields' => WeddingFields::business()];
    }

    public function change(User $u, array $v): void
    {
        DB::transaction(function () use ($u, $v) {
            if ($v['action'] === 'register') {
                WeddingAccess::check((bool) WeddingOperations::settings()->registration, 'Pendaftaran dan revisi mitra sedang ditutup.');
                $partner = WeddingPartner::whereUserId($u->id)->whereKind($v['kind'])->lockForUpdate()->firstOrNew();
                abort_if($partner->status === 'suspended', 403);
                $partner->fill(Arr::only($v, ['kind', 'name', 'data']) + ['user_id' => $u->id, 'status' => 'pending', 'reason' => null])->save();

                return;
            }
            abort_unless(in_array($v['action'], ['offer', 'reject'], true), 422);
            $lead = WeddingInquiry::findOrFail($v['id']);
            WeddingPartner::whereUserId($u->id)->whereStatus('approved')->lockForUpdate()->findOrFail($lead->partner_id);
            $lead = WeddingInquiry::lockForUpdate()->findOrFail($v['id']);
            WeddingAccess::check($lead->status === 'requested', 'Permintaan sudah diproses.');
            $lead->update($v['action'] === 'offer' ? ['status' => 'offered', 'price' => $v['price'], 'offer' => $v['offer']] : ['status' => 'rejected']);
        });
    }

    public function order(Wedding $w, User $u, array $v): void
    {
        if ($v['action'] === 'request') {
            $partner = WeddingPartner::whereStatus('approved')->findOrFail($v['id']);
            abort_if($partner->user_id === $u->id, 403);
            WeddingInquiry::create(['wedding_id' => $w->id, 'partner_id' => $partner->id, 'date' => $v['date'], 'message' => $v['message']]);

            return;
        }
        $lead = WeddingInquiry::whereWeddingId($w->id)->findOrFail($v['id']);
        $p = WeddingPartner::lockForUpdate()->findOrFail($lead->partner_id);
        $lead = WeddingInquiry::lockForUpdate()->findOrFail($lead->id);
        WeddingAccess::check(in_array($lead->status, ['requested', 'offered'], true), 'Permintaan sudah diproses.');
        if ($v['action'] === 'decline') {
            $lead->update(['status' => 'declined']);

            return;
        }
        WeddingAccess::check($p->status === 'approved' && $lead->status === 'offered', 'Penawaran tidak tersedia.');
        WeddingAccess::check(! WeddingInquiry::wherePartnerId($p->id)->whereDate('date', $lead->date)->whereStatus('booked')->lockForUpdate()->exists(), 'Jadwal mitra sudah terisi.');
        $lead->update(['status' => 'booked']);
        WeddingItem::create(['wedding_id' => $w->id, 'creator_id' => $u->id, 'kind' => 'bill', 'name' => $p->name, 'data' => ['amount' => $lead->price, 'note' => $lead->offer, 'category' => $p->data['category']]]);
    }
}
