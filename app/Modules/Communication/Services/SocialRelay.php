<?php

declare(strict_types=1);

namespace App\Modules\Communication\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SocialRelay
{
    /** Minimum gap between two dispatch claims per account (one Instagram write per 45 s). */
    private const DISPATCH_GAP = 45;

    public function publish(array $data, int $principal): array
    {
        // Canonical objects ignore JSON key order; list order and text bytes remain exact.
        $sort = function (mixed $value) use (&$sort): mixed {
            if (! is_array($value)) {
                return $value;
            }
            if (! array_is_list($value)) {
                ksort($value);
            }

            return array_map($sort, $value);
        };
        $raw = json_encode($sort($data['payload']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $hash = hash('sha256', $raw);
        $scope = array_intersect_key($data, array_flip(['channel', 'account_ref', 'delivery_id']));
        $time = fn (string $key) => isset($data[$key]) ? Carbon::parse($data[$key])->utc()->toDateTimeString() : null;

        return DB::transaction(function () use ($scope, $raw, $hash, $data, $principal, $time): array {
            $inserted = DB::table('social_relay_messages')->insertOrIgnore($scope + [
                'producer_id' => $principal, 'payload_hash' => $hash, 'payload' => Crypt::encryptString($raw),
                'status' => 'pending', 'expires_at' => $time('expires_at'), 'not_before' => $time('not_before'),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $row = DB::table('social_relay_messages')->where($scope)->lockForUpdate()->first();
            abort_unless($row && $row->producer_id === $principal && hash_equals($row->payload_hash, $hash), 409, 'relay_conflict');
            abort_unless($row->expires_at === $time('expires_at') && $row->not_before === $time('not_before'), 409, 'relay_expiry_conflict');
            if ($inserted) {
                $this->event($row->id, $principal, 'published');
                $this->trace($data['payload'], $row);
            }

            return ['delivery_id' => $row->delivery_id, 'status' => $row->status, 'duplicate' => ! (bool) $inserted];
        }, 3);
    }

    public function pull(array $data, int $principal): ?array
    {
        return DB::transaction(function () use ($data, $principal): ?array {
            $query = fn () => DB::table('social_relay_messages')->where('channel', $data['channel'])->where('account_ref', $data['account_ref']);
            if ($data['channel'] === 'dispatch') {
                // Dispatch is never redelivered: an expired dispatch or an unacknowledged claim may already have caused a send.
                $stale = $query()->where(fn ($q) => $q->where(fn ($q) => $q->whereIn('status', ['pending', 'claimed'])->where('expires_at', '<=', now()))
                    ->orWhere(fn ($q) => $q->where('status', 'claimed')->where('claim_expires_at', '<=', now())))->lockForUpdate()->get();
                foreach ($stale as $old) {
                    DB::table('social_relay_messages')->where('id', $old->id)->update(['status' => 'unknown', 'updated_at' => now()]);
                    $this->event($old->id, $principal, 'dispatch_expired');
                    $this->traceDispatch($old, ['status' => 'tidak_pasti', 'error_code' => 'claim_expired']);
                }
                $last = DB::table('social_relay_events as e')->join('social_relay_messages as m', 'm.id', '=', 'e.message_id')
                    ->where('m.channel', 'dispatch')->where('m.account_ref', $data['account_ref'])->where('e.action', 'claimed')->max('e.created_at');
                if ($last !== null && Carbon::parse($last)->addSeconds(self::DISPATCH_GAP)->isFuture()) {
                    return null;
                }
            }
            $row = $query()->where(function ($q) use ($data): void {
                $q->where('status', 'pending');
                if ($data['channel'] !== 'dispatch') {
                    $q->orWhere(fn ($q) => $q->where('status', 'claimed')->where('claim_expires_at', '<=', now()));
                }
            })->where(fn ($q) => $q->whereNull('not_before')->orWhere('not_before', '<=', now()))
                ->orderByRaw('coalesce(not_before, created_at)')->orderBy('id')->lockForUpdate()->first();
            if (! $row) {
                return null;
            }
            $token = bin2hex(random_bytes(32));
            // A scheduled dispatch has no expiry while waiting; once claimed it gets a 120 s lease and is never redelivered.
            $expires = $row->channel === 'dispatch' && $row->expires_at !== null ? Carbon::parse($row->expires_at) : now()->addSeconds(120);
            DB::table('social_relay_messages')->where('id', $row->id)->update([
                'status' => 'claimed', 'claim_hash' => hash('sha256', $token), 'claimed_by' => $principal,
                'claim_expires_at' => $expires, 'updated_at' => now(),
            ]);
            $this->event($row->id, $principal, 'claimed');
            if ($row->channel === 'dispatch') {
                $this->traceDispatch($row, ['status' => 'dieksekusi', 'claimed_at' => now()]);
            }

            return ['delivery_id' => $row->delivery_id, 'channel' => $row->channel, 'account_ref' => $row->account_ref,
                'claim_token' => $token, 'claim_expires_at' => $expires->toIso8601String(),
                'payload' => json_decode(Crypt::decryptString($row->payload), true, 32, JSON_THROW_ON_ERROR)];
        }, 3);
    }

    public function ack(array $data, int $principal): array
    {
        return DB::transaction(function () use ($data, $principal): array {
            $row = DB::table('social_relay_messages')->where(array_intersect_key($data, array_flip(['channel', 'account_ref', 'delivery_id'])))->lockForUpdate()->first();
            abort_unless($row && $row->claimed_by === $principal && is_string($row->claim_hash) && hash_equals($row->claim_hash, hash('sha256', $data['claim_token'])), 409, 'relay_claim_invalid');
            if ($row->status !== 'acknowledged') {
                abort_unless($row->status === 'claimed' && Carbon::parse($row->claim_expires_at)->isFuture(), 409, 'relay_claim_expired');
                DB::table('social_relay_messages')->where('id', $row->id)->update(['status' => 'acknowledged', 'payload' => null, 'acknowledged_at' => now(), 'updated_at' => now()]);
                $this->event($row->id, $principal, 'acknowledged');
                $traces = fn () => DB::table('social_relay_traces')->where('account_ref', $row->account_ref);
                if ($row->channel === 'comments') {
                    $traces()->where('comment_delivery_id', $row->delivery_id)->whereNull('office_received_at')->update(['office_received_at' => now(), 'updated_at' => now()]);
                    $traces()->where('comment_delivery_id', $row->delivery_id)->where('status', 'masuk')->update(['status' => 'di_office']);
                } elseif ($row->channel === 'receipts') {
                    $traces()->where('receipt_delivery_id', $row->delivery_id)->whereNull('confirmed_at')->update(['confirmed_at' => now(), 'updated_at' => now()]);
                }
            }

            return ['delivery_id' => $row->delivery_id, 'status' => 'acknowledged'];
        }, 3);
    }

    /** Operator-only one-comment recovery; absence from API alone never permits another POST. */
    public function recoverYoutubeReply(array $report, string $execution, ?string $approval = null, bool $noPost = false, bool $terminal = false): array
    {
        abort_unless(config('agent_office.enabled') && config('agent_office.social_relay_enabled'), 409, 'recovery_disabled');
        $expected = ['account_ref' => 'actstationcontinent-youtube', 'channel_id' => 'UCAuz2caKezp1CVrJ0HRUpsA',
            'media_id' => 'dJb_or0MLUw', 'comment_id' => 'UgyOp3eyZTM64OSBG2t4AaABAg',
            'reply_scan_complete' => true, 'own_reply_count' => 0, 'outcome' => 'no_own_reply_seen'];
        abort_unless(count($report) === 8 && ! array_diff(array_keys($report), [...array_keys($expected), 'checked_at'])
            && collect($expected)->every(fn ($value, $key) => ($report[$key] ?? null) === $value)
            && is_string($report['checked_at'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $report['checked_at'])
            && preg_match('/^[1-9][0-9]{0,19}$/D', $execution), 422, 'recovery_evidence_invalid');
        try {
            $checked = Carbon::parse($report['checked_at']);
        } catch (\Throwable) {
            abort(422, 'recovery_evidence_invalid');
        }
        abort_unless($checked->lte(now()) && $checked->gte(now()->subMinutes(5)), 409, 'recovery_evidence_stale');

        $operator = function_exists('posix_geteuid') ? 'uid:'.posix_geteuid() : 'windows:'.(getenv('USERNAME') ?: '');
        abort_unless($operator !== 'windows:', 409, 'recovery_operator_denied');

        return DB::transaction(function () use ($report, $expected, $execution, $approval, $noPost, $terminal, $operator): array {
            $trace = DB::table('social_relay_traces')->where('account_ref', $expected['account_ref'])
                ->where('comment_id', $expected['comment_id'])->lockForUpdate()->first();
            abort_unless($trace && $trace->platform === 'youtube' && $trace->media_id === $expected['media_id']
                && $trace->status === 'tidak_pasti' && $trace->error_code === 'claim_expired'
                && $trace->result_at === null && $trace->receipt_delivery_id === null && $trace->reply_id === null
                && $trace->commented_at !== null && Carbon::parse($trace->commented_at)->gte(now()->subDays(6)), 409, 'recovery_state_denied');
            $old = DB::table('social_relay_messages')->where('channel', 'dispatch')->where('account_ref', $expected['account_ref'])
                ->where('delivery_id', $trace->dispatch_delivery_id)->lockForUpdate()->first();
            abort_unless($old && $old->status === 'unknown' && $old->payload !== null && $old->claimed_by !== null
                && $old->claim_expires_at !== null && Carbon::parse($old->claim_expires_at)->lt(now())
                && ! DB::table('social_relay_events')->where('message_id', $old->id)->whereIn('action', ['recovery_approved', 'recovery_attempt'])->exists(), 409, 'recovery_state_denied');
            $payload = json_decode(Crypt::decryptString($old->payload), true, 32, JSON_THROW_ON_ERROR);
            abort_unless(($payload['account_ref'] ?? null) === $expected['account_ref'] && ($payload['platform'] ?? null) === 'youtube'
                && ($payload['account_id'] ?? null) === $expected['channel_id'] && ($payload['media_id'] ?? null) === $expected['media_id']
                && ($payload['comment_id'] ?? null) === $expected['comment_id'] && ($payload['item_id'] ?? null) === $trace->item_id
                && ($payload['lane'] ?? null) === 'reply_only' && array_key_exists('dm_text', $payload) && $payload['dm_text'] === null, 409, 'recovery_payload_denied');
            $evidence = $expected + ['checked_at' => $report['checked_at']];
            $hash = hash('sha256', json_encode(['delivery_id' => $old->delivery_id, 'payload_hash' => $old->payload_hash,
                'execution_id' => $execution, 'operator' => $operator, 'old_execution_terminal' => true, 'evidence' => $evidence], JSON_THROW_ON_ERROR));
            if ($approval === null) {
                return ['status' => 'preview', 'old_delivery_id' => $old->delivery_id, 'comment_id' => $expected['comment_id'],
                    'reply_text' => $payload['reply_text'], 'execution_id' => $execution, 'approval_hash' => $hash,
                    'operator' => $operator, 'warning' => 'ACC creates one new scheduled attempt. Confirm this old execution is terminal, cannot resume, and never reached public POST; API absence alone is insufficient.'];
            }
            abort_unless($noPost && $terminal && hash_equals($hash, $approval), 409, 'recovery_approval_denied');
            $principal = DB::table('agent_office_principals')->where('id', $old->producer_id)->first();
            abort_unless($principal && $principal->enabled, 409, 'recovery_principal_denied');
            $result = $this->publish(['channel' => 'dispatch', 'account_ref' => $expected['account_ref'],
                'delivery_id' => (string) Str::uuid(), 'payload' => $payload,
                'not_before' => now()->toIso8601String()], $old->producer_id);
            // ponytail: encrypted operator receipt in existing message store, never exposed as a pullable channel.
            $audit = json_encode(['old_delivery_id' => $old->delivery_id, 'new_delivery_id' => $result['delivery_id'],
                'approval_hash' => $hash, 'execution_id' => $execution, 'post_not_executed' => true,
                'old_execution_terminal' => true, 'approval_source' => 'operator_cli', 'operator' => $operator, 'evidence' => $evidence], JSON_THROW_ON_ERROR);
            DB::table('social_relay_messages')->insert(['channel' => 'recovery', 'account_ref' => $expected['account_ref'],
                'delivery_id' => $result['delivery_id'], 'producer_id' => $old->producer_id, 'payload_hash' => hash('sha256', $audit),
                'payload' => Crypt::encryptString($audit), 'status' => 'recorded', 'created_at' => now(), 'updated_at' => now()]);
            $this->event($old->id, $old->producer_id, 'recovery_approved');
            $freshId = DB::table('social_relay_messages')->where('channel', 'dispatch')->where('account_ref', $expected['account_ref'])
                ->where('delivery_id', $result['delivery_id'])->value('id');
            $this->event($freshId, $old->producer_id, 'recovery_attempt');
            DB::table('social_relay_traces')->where('id', $trace->id)->update(['claimed_at' => null, 'error_code' => null, 'updated_at' => now()]);

            return $result + ['old_delivery_id' => $old->delivery_id, 'approval_hash' => $hash];
        }, 3);
    }

    /** Monitoring trace per comment for the internal table. Texts encrypted; not approval authority. */
    private function trace(array $payload, object $row): void
    {
        $now = now();
        if ($row->channel === 'comments') {
            foreach ($payload['comments'] as $comment) {
                DB::table('social_relay_traces')->insertOrIgnore(['account_ref' => $row->account_ref, 'platform' => $payload['platform'],
                    'comment_id' => $comment['id'], 'media_id' => $payload['media']['id'], 'permalink' => $payload['media']['permalink'],
                    'username' => $comment['username'] ?? null, 'comment_text' => Crypt::encryptString($comment['text']),
                    'commented_at' => Carbon::parse($comment['timestamp'])->utc(), 'status' => 'masuk', 'received_at' => $now,
                    'comment_delivery_id' => $row->delivery_id, 'created_at' => $now, 'updated_at' => $now]
                    + (isset($comment['subscriber_verified_at']) ? ['subscriber_verified_at' => Crypt::encryptString($comment['subscriber_verified_at'])] : []));
            }
        } elseif ($row->channel === 'dispatch') {
            $values = ['item_id' => $payload['item_id'], 'dispatch_delivery_id' => $row->delivery_id, 'lane' => $payload['lane'],
                'reply_text' => Crypt::encryptString($payload['reply_text']), 'dm_text' => $payload['dm_text'] === null ? null : Crypt::encryptString($payload['dm_text']),
                'scheduled_for' => $row->not_before ?? $now, 'dispatched_at' => $now, 'status' => 'terjadwal', 'updated_at' => $now];
            if (DB::table('social_relay_traces')->where('account_ref', $row->account_ref)->where('comment_id', $payload['comment_id'])->update($values) === 0) {
                // Comment collected before tracing existed: keep the reply visible anyway.
                DB::table('social_relay_traces')->insertOrIgnore($values + ['account_ref' => $row->account_ref, 'platform' => $payload['platform'],
                    'comment_id' => $payload['comment_id'], 'media_id' => $payload['media_id'], 'created_at' => $now]);
            }
        } elseif ($row->channel === 'receipts') {
            [$reply, $dm] = [$payload['reply']['state'], $payload['dm']['state']];
            $status = in_array('unknown', [$reply, $dm], true) ? 'tidak_pasti' : ($reply === 'sent' && in_array($dm, ['sent', 'skipped'], true) ? 'terkirim' : 'gagal');
            DB::table('social_relay_traces')->where('account_ref', $row->account_ref)->where('item_id', $payload['item_id'])->update([
                'status' => $status, 'reply_state' => $reply, 'dm_state' => $dm, 'reply_id' => $payload['reply']['id'] ?? null,
                'error_code' => $payload['error_code'] ?? null, 'result_at' => $now, 'receipt_delivery_id' => $row->delivery_id, 'updated_at' => $now]);
        }
    }

    private function traceDispatch(object $row, array $values): void
    {
        DB::table('social_relay_traces')->where('account_ref', $row->account_ref)->where('dispatch_delivery_id', $row->delivery_id)
            ->whereNotIn('status', ['terkirim', 'gagal'])->update($values + ['updated_at' => now()]);
    }

    private function event(int $message, int $principal, string $action): void
    {
        DB::table('social_relay_events')->insert(['message_id' => $message, 'principal_id' => $principal, 'action' => $action, 'created_at' => now()]);
    }
}
