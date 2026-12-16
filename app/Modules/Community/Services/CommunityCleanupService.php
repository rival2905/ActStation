<?php

declare(strict_types=1);

namespace App\Modules\Community\Services;

use App\Modules\Community\Models\Community;
use App\Modules\Community\Models\CommunityAthlete;
use App\Modules\Community\Models\CommunityCoach;
use App\Modules\Community\Models\CommunityInvitation;
use App\Modules\Community\Models\CommunityOfficial;
use App\Modules\Community\Models\SchoolRegistration;
use Illuminate\Support\Facades\DB;

class CommunityCleanupService
{
    /**
     * Clean up related records and release NPSN when a community is soft-deleted
     * so schools/members can cleanly re-register from scratch.
     *
     * @return array{school_registrations: int, officials: int, athletes: int, coaches: int, invitations: int, drafts: int, npsn_released: bool}
     */
    public function cleanupDeletedCommunity(Community $community): array
    {
        return DB::transaction(function () use ($community): array {
            $locked = Community::withTrashed()->whereKey($community->id)->lockForUpdate()->firstOrFail();

            $npsnReleased = false;
            if ($locked->npsn !== null || $locked->is_active) {
                $npsnReleased = $locked->npsn !== null;
                $locked->forceFill([
                    'npsn' => null,
                    'is_active' => false,
                ])->save();
            }

            $schoolRegs = SchoolRegistration::where('community_id', $locked->id)
                ->whereIn('status', ['pending', 'approved'])
                ->update([
                    'status' => 'rejected',
                    'admin_review_status' => 'rejected',
                    'rejection_reason' => 'Komunitas dihapus oleh admin.',
                    'email_token_hash' => null,
                    'expires_at' => null,
                    'updated_at' => now(),
                ]);

            $officials = CommunityOfficial::where('community_id', $locked->id)
                ->whereNull('ended_at')
                ->whereIn('status', ['pending', 'active'])
                ->update([
                    'status' => 'inactive',
                    'ended_at' => today(),
                    'updated_at' => now(),
                ]);

            $athletes = CommunityAthlete::where('community_id', $locked->id)
                ->whereNull('left_at')
                ->whereIn('status', ['pending', 'active'])
                ->update([
                    'status' => 'left',
                    'left_at' => now(),
                    'updated_at' => now(),
                ]);

            $coaches = CommunityCoach::where('community_id', $locked->id)
                ->whereNull('ended_at')
                ->whereIn('status', ['pending', 'active'])
                ->update([
                    'status' => 'inactive',
                    'ended_at' => today(),
                    'updated_at' => now(),
                ]);

            $invitations = CommunityInvitation::where('community_id', $locked->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'revoked',
                    'updated_at' => now(),
                ]);

            $drafts = DB::table('event_registration_drafts')
                ->where('community_id', $locked->id)
                ->whereNull('participant_id')
                ->delete();

            if (! $locked->trashed()) {
                $locked->delete();
            }

            return [
                'school_registrations' => $schoolRegs,
                'officials' => $officials,
                'athletes' => $athletes,
                'coaches' => $coaches,
                'invitations' => $invitations,
                'drafts' => $drafts,
                'npsn_released' => $npsnReleased,
            ];
        });
    }
}
