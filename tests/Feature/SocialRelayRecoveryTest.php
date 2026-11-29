<?php

declare(strict_types=1);

use App\Models\AgentOfficePrincipal;
use App\Modules\Communication\Services\SocialRelay;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

test('boneka recovery previews then requires exact fresh evidence acc and no post attestation once', function () {
    agentOfficeFixtureGuard();
    DB::beginTransaction();
    try {
        $office = AgentOfficePrincipal::create(['name' => 'Synthetic recovery office', 'enabled' => true]);
        $sender = AgentOfficePrincipal::create(['name' => 'Synthetic recovery sender', 'enabled' => true]);
        $relay = app(SocialRelay::class);
        $body = ['channel' => 'dispatch', 'account_ref' => 'actstationcontinent-youtube', 'delivery_id' => (string) Str::uuid(),
            'not_before' => now()->toIso8601String(), 'payload' => [
                'item_id' => (string) Str::uuid(), 'account_ref' => 'actstationcontinent-youtube', 'platform' => 'youtube',
                'account_id' => 'UCAuz2caKezp1CVrJ0HRUpsA', 'comment_id' => 'UgyOp3eyZTM64OSBG2t4AaABAg',
                'media_id' => 'dJb_or0MLUw', 'lane' => 'reply_only', 'reply_text' => 'Synthetic approved reply',
                'dm_text' => null, 'lease_token' => str_repeat('a', 64)]];
        $relay->publish($body, $office->id);
        $oldClaim = $relay->pull(['channel' => 'dispatch', 'account_ref' => $body['account_ref']], $sender->id);
        $this->travel(121)->seconds();
        $relay->pull(['channel' => 'dispatch', 'account_ref' => $body['account_ref']], $sender->id);
        $report = ['checked_at' => now()->toIso8601String(), 'account_ref' => $body['account_ref'],
            'channel_id' => $body['payload']['account_id'], 'media_id' => 'dJb_or0MLUw',
            'comment_id' => $body['payload']['comment_id'], 'reply_scan_complete' => true,
            'own_reply_count' => 0, 'outcome' => 'no_own_reply_seen'];
        $report = array_reverse($report, true); // JSON object order is not authority.
        DB::table('social_relay_traces')->where('comment_id', $body['payload']['comment_id'])->update(['commented_at' => now()->subDay()]);
        config(['agent_office.enabled' => true, 'agent_office.social_relay_enabled' => true]);
        $preview = $relay->recoverYoutubeReply($report, '367001');
        expect($preview['status'])->toBe('preview')->and($preview['reply_text'])->toBe('Synthetic approved reply');
        $file = str_replace('\\', '/', getenv('TMPDIR')).'/recovery-report-'.bin2hex(random_bytes(5)).'.json';
        file_put_contents($file, json_encode([$report], JSON_THROW_ON_ERROR));
        try {
            $this->artisan('social-relay:recover-youtube-boneka', ['report' => $file, '--execution' => '367001'])
                ->expectsOutputToContain('preview')->assertSuccessful();
        } finally {
            unlink($file);
        }
        expect(DB::table('social_relay_messages')->where('channel', 'dispatch')->count())->toBe(1);
        try {
            $relay->recoverYoutubeReply($report, '367001', $preview['approval_hash'], true);
            $this->fail('Nonterminal old execution accepted');
        } catch (HttpException $e) {
            expect($e->getStatusCode())->toBe(409);
        }
        config(['agent_office.social_relay_enabled' => false]);
        try {
            $relay->recoverYoutubeReply($report, '367001', $preview['approval_hash'], true, true);
            $this->fail('Disabled relay bypassed');
        } catch (HttpException $e) {
            expect($e->getStatusCode())->toBe(409);
        }
        config(['agent_office.social_relay_enabled' => true]);
        foreach (['result_at' => now()->toDateTimeString(), 'commented_at' => now()->subDays(7)->toDateTimeString()] as $field => $value) {
            $trace = DB::table('social_relay_traces')->where('comment_id', $body['payload']['comment_id'])->first();
            DB::table('social_relay_traces')->where('id', $trace->id)->update([$field => $value]);
            try {
                $relay->recoverYoutubeReply($report, '367001', $preview['approval_hash'], true, true);
                $this->fail('Invalid trace recovered');
            } catch (HttpException $e) {
                expect($e->getStatusCode())->toBe(409);
            }
            DB::table('social_relay_traces')->where('id', $trace->id)->update([$field => $trace->$field]);
        }
        foreach ([[$report, 'bad', true], [$report, $preview['approval_hash'], false],
            [array_replace($report, ['reply_scan_complete' => false]), $preview['approval_hash'], true],
            [array_replace($report, ['own_reply_count' => 1]), $preview['approval_hash'], true],
            [array_replace($report, ['comment_id' => 'other']), $preview['approval_hash'], true],
            [array_replace($report, ['checked_at' => now()->subMinutes(6)->toIso8601String()]), $preview['approval_hash'], true],
            [array_replace($report, ['checked_at' => now()->addMinute()->toIso8601String()]), $preview['approval_hash'], true],
            [array_replace($report, ['checked_at' => 'yesterday']), $preview['approval_hash'], true],
            [array_replace($report, ['own_reply_count' => '0']), $preview['approval_hash'], true],
            [$report + ['extra' => true], $preview['approval_hash'], true],
        ] as [$evidence, $hash, $noPost]) {
            try {
                $relay->recoverYoutubeReply($evidence, '367001', $hash, $noPost, true);
                $this->fail('Unsafe recovery accepted');
            } catch (HttpException $e) {
                expect($e->getStatusCode())->toBeIn([409, 422]);
            }
        }
        file_put_contents($file, json_encode($report, JSON_THROW_ON_ERROR));
        try {
            $this->artisan('social-relay:recover-youtube-boneka', ['report' => $file, '--execution' => '367001',
                '--approve' => $preview['approval_hash'], '--post-not-executed' => true, '--old-execution-terminal' => true])
                ->expectsOutputToContain('readback_status')->assertSuccessful();
        } finally {
            unlink($file);
        }
        $result = (array) DB::table('social_relay_messages')->where('channel', 'dispatch')->where('delivery_id', '!=', $body['delivery_id'])->first();
        expect($result['status'])->toBe('pending')->and($result['delivery_id'])->not->toBe($body['delivery_id']);
        $receipt = DB::table('social_relay_messages')->where('channel', 'recovery')->where('delivery_id', $result['delivery_id'])->first();
        $audit = json_decode(Crypt::decryptString($receipt->payload), true, 16, JSON_THROW_ON_ERROR);
        expect($audit['approval_hash'])->toBe($preview['approval_hash'])->and($audit['post_not_executed'])->toBeTrue();
        expect($audit['old_execution_terminal'])->toBeTrue()->and($audit['approval_source'])->toBe('operator_cli')
            ->and($audit['operator'])->toBeString()->not->toBeEmpty();
        $old = DB::table('social_relay_messages')->where('delivery_id', $body['delivery_id'])->first();
        expect($old->status)->toBe('unknown')->and($old->payload)->not->toBeNull();
        $fresh = $relay->pull(['channel' => 'dispatch', 'account_ref' => $body['account_ref']], $sender->id);
        expect($fresh['payload'])->toEqual($body['payload'])->and($fresh['claim_token'])->not->toBe($oldClaim['claim_token']);
        $this->travel(121)->seconds();
        $relay->pull(['channel' => 'dispatch', 'account_ref' => $body['account_ref']], $sender->id);
        $report['checked_at'] = now()->toIso8601String();
        try {
            $relay->recoverYoutubeReply($report, '367001', $preview['approval_hash'], true, true);
            $this->fail('Recovery replay accepted');
        } catch (HttpException $e) {
            expect($e->getStatusCode())->toBe(409);
        }
        expect(DB::table('social_relay_messages')->where('channel', 'dispatch')->count())->toBe(2);
    } finally {
        DB::rollBack();
        $this->travelBack();
    }
});
