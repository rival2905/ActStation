<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Communication\Services\SocialRelay;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecoverYoutubeReply extends Command
{
    protected $signature = 'social-relay:recover-youtube-boneka {report : JSON report from Recovery Check} {--execution= : Old n8n execution inspected} {--approve= : Exact preview approval_hash} {--post-not-executed : Attest supplied execution never reached public POST} {--old-execution-terminal : Attest supplied execution has ended or been cancelled and cannot resume}';

    protected $description = 'Preview by default; one operator-approved recovery for Rumah boneka only';

    public function handle(SocialRelay $relay): int
    {
        try {
            $path = $this->argument('report');
            if (! is_string($path) || ! is_file($path) || is_link($path) || filesize($path) > 8192) {
                throw new \RuntimeException('recovery_report_denied');
            }
            $report = json_decode(file_get_contents($path), true, 16, JSON_THROW_ON_ERROR);
            // n8n copies either one report object or its single-item output array.
            if (is_array($report) && array_is_list($report) && count($report) === 1) {
                $report = $report[0];
            }
            if (! is_array($report)) {
                throw new \RuntimeException('recovery_report_denied');
            }
            $result = $relay->recoverYoutubeReply($report, (string) $this->option('execution'),
                $this->option('approve'), (bool) $this->option('post-not-executed'), (bool) $this->option('old-execution-terminal'));
            if ($result['status'] !== 'preview') {
                $row = DB::table('social_relay_messages')->where('channel', 'dispatch')
                    ->where('account_ref', 'actstationcontinent-youtube')->where('delivery_id', $result['delivery_id'])->first();
                if (! $row || ! in_array($row->status, ['pending', 'claimed', 'acknowledged', 'unknown'], true)) {
                    throw new \RuntimeException('recovery_readback_failed');
                }
                $result['readback_status'] = $row->status;
            }
            $this->line(json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            $this->error(preg_match('/^recovery_[a-z_]+$/D', $message) ? $message : 'recovery_failed');

            return self::FAILURE;
        }
    }
}
