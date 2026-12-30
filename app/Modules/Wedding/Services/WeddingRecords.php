<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Services;

use App\Models\User;
use App\Modules\Wedding\Models\Wedding;
use App\Modules\Wedding\Models\WeddingItem;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WeddingRecords
{
    public function __construct(private WeddingAccess $access) {}

    public function rows(Wedding $w, object $m, User $u)
    {
        $query = WeddingItem::whereWeddingId($w->id)->whereIn('kind', $this->access->kinds($m, $w));
        if ($this->access->couple($m)) {
            $query->withTrashed();
        }

        return $query->orderBy('id')->get()->filter(fn ($i) => $this->access->visible($m, $w, $i, $u))->map(function ($i) use ($m) {
            if ($m->role === 'gate') {
                $i->data = Arr::only($i->data, ['quota', 'seat', 'session', 'checked', 'souvenir', 'admission']);
            }
            if (! $this->access->couple($m)) {
                $i->makeHidden('pass');
            }
            $i->has_file = (bool) $i->attachment;

            return $i;
        })->values();
    }

    public function download(User $u, string $wedding, int $id)
    {
        $w = Wedding::findOrFail($wedding);
        $m = $this->access->member($w, $u);
        $i = WeddingItem::whereWeddingId($w->id)->findOrFail($id);
        abort_unless($this->access->couple($m) && $i->attachment && $this->access->visible($m, $w, $i, $u), 403);

        return Storage::disk('local')->download($i->attachment, 'berkas-'.$i->id.'.'.pathinfo($i->attachment, PATHINFO_EXTENSION), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function change(Wedding $w, object $m, User $u, array $v): void
    {
        $action = $v['action'];
        $query = WeddingItem::whereWeddingId($w->id);
        $i = isset($v['id']) ? (clone $query)->when($action === 'restoreItem', fn ($q) => $q->onlyTrashed())->findOrFail($v['id']) : new WeddingItem(['wedding_id' => $w->id, 'creator_id' => $u->id, 'kind' => $v['kind']]);
        if ($i->exists) {
            abort_unless($this->access->visible($m, $w, $i, $u), 403);
        }
        $kind = $i->kind;
        $d = $action === 'item' ? $v['data'] : $i->data;
        $this->access->allowWrite($m, $kind, $d, $w);
        if ($kind === 'document' && $i->attachment) {
            abort_unless($i->creator_id === $u->id, 403);
        }
        if ($action === 'remove') {
            WeddingAccess::check($kind !== 'run' || empty($d['started']), 'Jeda agenda aktif dahulu.');
            if ($kind === 'bill') {
                WeddingAccess::check(! (clone $query)->whereKind('payment')->where('data->bill', (int) $i->id)->exists(), 'Hapus pembayaran terkait terlebih dahulu.');
            }
            if ($kind === 'guest') {
                WeddingAccess::check(empty($d['checked']), 'Tamu sudah check-in.');
            }
            $i->delete();

            return;
        }
        if ($action === 'restoreItem') {
            abort_unless($this->access->couple($m), 403);
            if ($kind === 'gift' && $i->template_id) {
                WeddingAccess::check(! (clone $query)->whereTemplateId($i->template_id)->exists(), 'Rekomendasi ini sudah ada di daftar.');
            }
            if ($kind === 'guest') {
                $i->pass = Str::random(40);
                $i->data = array_replace($d, ['admission' => Str::random(40)]);
            }
            $i->restore();
            $this->validateBalances($w, $i);

            return;
        }
        if ($action === 'resetPass') {
            abort_unless($kind === 'guest' && $this->access->couple($m), 403);
            $i->update(['pass' => Str::random(40), 'data' => array_replace($d, ['admission' => Str::random(40)])]);

            return;
        }
        abort_unless($kind === $v['kind'], 422);
        foreach (['qty', 'price', 'actual', 'discount', 'shipping', 'amount', 'bill', 'quota', 'minutes'] as $key) {
            if (isset($d[$key])) {
                $d[$key] = (int) $d[$key];
            }
        }
        $old = $i->data ?? [];
        if ($kind === 'guest') {
            $d += Arr::only($old, ['attending', 'wish', 'checked', 'souvenir']);
            WeddingAccess::check($d['quota'] >= max($d['attending'] ?? 0, $d['checked'] ?? 0), 'Kuota di bawah RSVP atau kehadiran.');
            if (! empty($d['checked'])) {
                WeddingAccess::check($old['session'] === $d['session'], 'Sesi sudah dipakai untuk check-in.');
            }
            $i->pass ??= Str::random(40);
            $d['admission'] = $old['admission'] ?? Str::random(40);
        }
        if ($kind === 'task') {
            WeddingAccess::check(empty($d['date']) || empty($d['start']) || $d['start'] <= $d['date'], 'Tanggal mulai melebihi tenggat.');
            if (($old['date'] ?? null) === ($d['date'] ?? null)) {
                $d += Arr::only($old, ['offset']);
            }
        }
        if ($kind === 'run') {
            $d += Arr::only($old, ['mode', 'started', 'elapsed']);
        }
        if ($kind === 'gift') {
            WeddingAccess::check(empty($d['paid']) || isset($d['actual']), 'Isi harga aktual total sebelum menandai sudah dibayar.');
            WeddingAccess::check(($d['discount'] ?? 0) <= ($d['actual'] ?? $d['price'] * $d['qty']) + ($d['shipping'] ?? 0), 'Diskon melebihi harga barang.');
            if (! empty($d['url'])) {
                $d['manual'] = true;
            }
        }
        $i->fill(['name' => $v['name'], 'data' => $d]);
        $i->save();
        $this->validateBalances($w, $i);
        if (isset($v['file'])) {
            abort_unless($this->access->couple($m) && in_array($kind, ['document', 'payment', 'gift', 'album', 'bill'], true), 403);
            $previous = $i->attachment;
            $path = $v['file']->store('weddings/'.$w->id, 'local');
            abort_unless($path, 500);
            $i->update(['attachment' => $path, 'creator_id' => $u->id]);
            if ($previous) {
                DB::afterCommit(fn () => Storage::disk('local')->delete($previous));
            }
        }
    }

    private function validateBalances(Wedding $w, WeddingItem $item): void
    {
        if (! in_array($item->kind, ['bill', 'payment'], true)) {
            return;
        }
        $billId = $item->kind === 'bill' ? $item->id : $item->data['bill'];
        $query = WeddingItem::whereWeddingId($w->id);
        $bill = (clone $query)->whereKind('bill')->findOrFail($billId);
        $paid = $query->whereKind('payment')->where('data->bill', (int) $billId)->get()->sum(fn ($p) => $p->data['amount']);
        WeddingAccess::check($paid <= $bill->data['amount'], 'Pembayaran melebihi nilai kontrak.');
    }

    public function control(Wedding $w, object $m, array $v): void
    {
        abort_unless($w->status === 'live' && in_array($m->role, ['wo', 'owner', 'partner'], true), 403);
        $runs = WeddingItem::whereWeddingId($w->id)->whereKind('run')->get();
        $item = $runs->findOrFail($v['id']);
        $d = $item->data;
        $mode = $v['mode'];
        if ($mode === 'start') {
            WeddingAccess::check(! $runs->contains(fn ($r) => ($r->data['mode'] ?? null) === 'start'), 'Jeda atau selesaikan agenda aktif dahulu.');
        }
        if ($mode === 'pause') {
            WeddingAccess::check(($d['mode'] ?? null) === 'start', 'Agenda belum berjalan.');
        }
        $d['elapsed'] = $mode === 'reset' ? 0 : ($d['elapsed'] ?? 0) + (! empty($d['started']) ? max(0, time() - $d['started']) : 0);
        $d['started'] = $mode === 'start' ? time() : null;
        $d['mode'] = $mode;
        $item->update(['data' => $d]);
    }
}
