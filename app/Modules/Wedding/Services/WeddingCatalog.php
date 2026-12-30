<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Services;

use App\Modules\Wedding\Models\Wedding;
use App\Modules\Wedding\Models\WeddingItem;
use App\Modules\Wedding\Models\WeddingPartner;
use App\Modules\Wedding\Models\WeddingTemplate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class WeddingCatalog
{
    public function admin(): array
    {
        return [
            'settings' => WeddingOperations::settings(),
            'tickets' => DB::table('wedding_tickets')->latest('id')->get(),
            'templates' => WeddingTemplate::orderBy('id')->get(),
            'fields' => WeddingFields::templates(),
            'partners' => WeddingPartner::latest('updated_at')->get(),
            'events' => Wedding::latest('updated_at')->get(['id', 'date', 'status', 'published', 'suspension', 'archived_at', 'updated_at']),
            'log' => DB::table('wedding_logs')->whereNull('wedding_id')->latest('id')->limit(100)->get(),
            'stats' => DB::table('wedding_items')->whereNull('deleted_at')->whereIn('kind', ['guest', 'gift'])->selectRaw('kind, count(*) as total, template_id')->groupBy('kind', 'template_id')->get(),
        ];
    }

    public function manage(array $v): array
    {
        DB::transaction(function () use ($v) {
            switch ($v['action']) {
                case 'settings':
                case 'reply':
                    WeddingOperations::manage($v);
                    break;
                case 'products':
                    foreach ($v['rows'] as $row) {
                        WeddingTemplate::create(['kind' => 'product', 'active' => false, 'name' => $row['name'], 'data' => Arr::except($row, 'name')]);
                    }
                    WeddingAccess::log('Impor draf produk · '.count($v['rows']));
                    break;
                case 'template':
                    // Serialize default switches across packages.
                    if ($v['kind'] === 'package') {
                        WeddingTemplate::whereKind('package')->orderBy('id')->lockForUpdate()->get();
                    }
                    $t = isset($v['id']) ? WeddingTemplate::whereKind($v['kind'])->lockForUpdate()->findOrFail($v['id']) : new WeddingTemplate;
                    if ($t->exists) {
                        abort_if($t->version !== (int) $v['version'], 409, 'Templat telah berubah. Muat ulang.');
                    }
                    $data = $v['kind'] === 'category' ? [] : ($v['data'] ?? []);
                    if ($v['kind'] === 'package') {
                        WeddingAccess::check(WeddingTemplate::whereKind('product')->whereIn('id', $data['products'])->count() === count($data['products']), 'Pilihan produk tidak valid.');
                    }
                    $default = $v['kind'] === 'package' && $v['active'] && ($v['is_default'] ?? false);
                    if ($default) {
                        WeddingTemplate::whereKind('package')->where('is_default', true)->where('id', '!=', $t->id ?? 0)->update(['is_default' => false, 'version' => DB::raw('version + 1')]);
                    }
                    $t->fill(Arr::only($v, ['kind', 'name', 'active']));
                    $t->is_default = $default;
                    $t->version = ($t->version ?? 0) + 1;
                    $t->data = $data;
                    $t->save();
                    WeddingAccess::log("Templat $t->kind #$t->id · v$t->version");
                    break;
                case 'moderate':
                    $w = Wedding::lockForUpdate()->findOrFail($v['wedding']);
                    $w->update(['suspension' => $v['suspend'] ? $v['reason'] : null]);
                    WeddingAccess::log(($v['suspend'] ? 'Tangguhkan ' : 'Pulihkan ').$w->id, null, $v['reason']);
                    break;
                case 'verify':
                    $p = WeddingPartner::lockForUpdate()->findOrFail($v['id']);
                    $p->update(Arr::only($v, ['status', 'reason']));
                    WeddingAccess::log("Mitra #$p->id · $p->status", null, $p->reason);
                    break;
                default: abort(422);
            }
        });

        return $this->admin();
    }

    public function active()
    {
        return WeddingTemplate::where('active', true)->get(['id', 'name', 'data', 'kind', 'is_default']);
    }

    public function initialize(Wedding $w, ?int $package): void
    {
        $templates = $this->active();
        foreach ($templates as $t) {
            $d = match ($t->kind) {
                'task' => ['status' => 'Belum', 'offset' => $t->data['offset'], 'date' => $w->date ? CarbonImmutable::parse($w->date)->addDays((int) $t->data['offset'])->toDateString() : null],
                'run' => $t->data,
                'document' => ['status' => 'Belum', 'note' => $t->data['url'] ?? null],

                default => null
            };
            if ($d !== null) {
                WeddingItem::create(['creator_id' => $w->owner_id, 'wedding_id' => $w->id, 'kind' => $t->kind, 'template_id' => $t->id, 'name' => $t->name, 'data' => $d]);
            }
        }
        if (! empty($w->details['budget']) && $templates->where('kind', 'budget')->sum(fn ($t) => (int) $t->data['percent']) === 100) {
            $this->scenario($w, $w->owner_id, ['name' => 'Awal', 'amount' => $w->details['budget']]);
        }
        if ($package === 0) {
            return;
        }
        $packs = $templates->where('kind', 'package');
        $selected = $package ? $packs->firstWhere('id', $package) : $packs->firstWhere('is_default', true);
        WeddingAccess::check(! $package || $selected !== null, 'Paket tidak aktif.');
        if ($selected) {
            $this->gifts($w, $selected->data['products'], $w->owner_id);
        }
    }

    public function scenario(Wedding $w, int $userId, array $v): void
    {
        $rules = WeddingTemplate::whereKind('budget')->where('active', true)->orderBy('id')->get();
        WeddingAccess::check($rules->sum(fn ($r) => (int) $r->data['percent']) === 100, 'Total persentase alokasi aktif harus 100%.');
        WeddingAccess::check(! WeddingItem::whereWeddingId($w->id)->whereKind('budget')->where('data->scenario', $v['name'])->exists(), 'Nama skenario sudah digunakan.');
        $remaining = (int) $v['amount'];
        foreach ($rules as $k => $rule) {
            $amount = $k === $rules->count() - 1 ? $remaining : intdiv((int) $v['amount'] * (int) $rule->data['percent'], 100);
            WeddingItem::create(['wedding_id' => $w->id, 'creator_id' => $userId, 'kind' => 'budget', 'name' => $rule->name, 'data' => ['scenario' => $v['name'], 'amount' => $amount]]);
            $remaining -= $amount;
        }
    }

    public function gifts(Wedding $w, array $ids, int $userId): void
    {
        $existing = WeddingItem::whereWeddingId($w->id)->whereKind('gift')->pluck('template_id');
        foreach (WeddingTemplate::where('active', true)->whereKind('product')->whereIn('id', $ids)->get() as $p) {
            if ($existing->contains($p->id)) {
                continue;
            }
            WeddingItem::create(['creator_id' => $userId, 'template_id' => $p->id, 'wedding_id' => $w->id, 'kind' => 'gift', 'name' => $p->name, 'data' => Arr::only($p->data, ['category', 'photo', 'price', 'qty', 'note']) + ['status' => 'Belum']]);
        }
    }

    public function follow(Wedding $w, int $id, string $slot): string
    {
        $i = WeddingItem::whereWeddingId($w->id)->whereKind('gift')->findOrFail($id);
        abort_if(! empty($i->data['url']) || ! empty($i->data['manual']), 404);
        $p = WeddingTemplate::whereKind('product')->where('active', true)->findOrFail($i->template_id);
        $url = $p->data[$slot] ?? null;
        abort_unless($url && empty($p->data['direct']), 404);
        $p->increment('clicks');

        return $url;
    }
}
