<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Community\Models\Community;
use App\Modules\Community\Services\CommunityCleanupService;
use Illuminate\Console\Command;

class CleanupDeletedCommunitiesCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'communities:cleanup-deleted';

    /**
     * @var string
     */
    protected $description = 'Release NPSN and clean up orphan school registrations, members, invitations, and drafts for soft-deleted communities';

    public function handle(CommunityCleanupService $cleanupService): int
    {
        $trashed = Community::onlyTrashed()->get();

        if ($trashed->isEmpty()) {
            $this->info('Tidak ada komunitas terhapus yang perlu dibersihkan.');

            return self::SUCCESS;
        }

        foreach ($trashed as $community) {
            $stats = $cleanupService->cleanupDeletedCommunity($community);
            $this->line(sprintf(
                'Community #%d (%s): npsn_released=%s, school_regs=%d, officials=%d, athletes=%d, coaches=%d, invitations=%d, drafts=%d',
                $community->id,
                $community->name,
                $stats['npsn_released'] ? 'yes' : 'no',
                $stats['school_registrations'],
                $stats['officials'],
                $stats['athletes'],
                $stats['coaches'],
                $stats['invitations'],
                $stats['drafts'],
            ));
        }

        $this->info('Pembersihan komunitas terhapus selesai.');

        return self::SUCCESS;
    }
}
