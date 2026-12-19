<?php

declare(strict_types=1);

namespace App\Modules\Community\Services;

use App\Models\User;
use App\Modules\Community\Models\Community;
use App\Modules\Community\Models\CommunityAthlete;
use App\Modules\Community\Models\CommunityCoach;
use App\Modules\Community\Models\CommunityInvitation;
use App\Modules\Community\Models\CommunityOfficial;
use App\Modules\Community\Models\SchoolRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class CommunityCleanupService
{
    /**
     * Clean up related records and release unique identifiers (NPSN, slug, link handles)
     * when a community is soft-deleted so schools/clubs/members can cleanly re-register from scratch.
     *
     * @return array{school_registrations: int, officials: int, athletes: int, coaches: int, invitations: int, drafts: int, link_pages: int, npsn_released: bool, slug_released: bool}
     */
    public function cleanupDeletedCommunity(Community $community): array
    {
        return DB::transaction(function () use ($community): array {
            $locked = Community::withTrashed()->whereKey($community->id)->lockForUpdate()->firstOrFail();

            $npsnReleased = $locked->npsn !== null;
            $slugReleased = ! str_contains((string) $locked->slug, '-del-'.$locked->id.'-');

            $newSlug = $slugReleased
                ? Str::limit((string) $locked->slug, 180, '').'-del-'.$locked->id.'-'.Str::lower(Str::random(4))
                : (string) $locked->slug;

            if ($npsnReleased || $slugReleased || $locked->is_active) {
                $locked->forceFill([
                    'npsn' => null,
                    'slug' => $newSlug,
                    'is_active' => false,
                ])->save();
            }

            $schoolRegIds = SchoolRegistration::where('community_id', $locked->id)->pluck('id')->all();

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

            if (! empty($schoolRegIds) && Schema::hasTable('school_authority_changes')) {
                DB::table('school_authority_changes')
                    ->whereIn('school_registration_id', $schoolRegIds)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'cancelled',
                        'updated_at' => now(),
                    ]);
            }

            $affectedOfficialUserIds = CommunityOfficial::where('community_id', $locked->id)
                ->whereNull('ended_at')
                ->whereIn('status', ['pending', 'active'])
                ->pluck('user_id')
                ->unique()
                ->all();

            $officials = CommunityOfficial::where('community_id', $locked->id)
                ->whereNull('ended_at')
                ->whereIn('status', ['pending', 'active'])
                ->update([
                    'status' => 'inactive',
                    'ended_at' => today(),
                    'updated_at' => now(),
                ]);

            if (! empty($affectedOfficialUserIds)) {
                $memberRole = Role::where('name', 'member')->where('guard_name', 'web')->first();
                foreach ($affectedOfficialUserIds as $uid) {
                    $stillManagesOther = CommunityOfficial::query()
                        ->where('user_id', $uid)
                        ->where('community_id', '!=', $locked->id)
                        ->where('status', 'active')
                        ->whereNull('ended_at')
                        ->whereHas('community', fn ($q) => $q->where('is_active', true))
                        ->exists();

                    if (! $stillManagesOther) {
                        $u = User::find($uid);
                        if ($u && $u->hasRole('community_manager')) {
                            $u->removeRole('community_manager');
                            if ($memberRole && ! $u->hasAnyRole(['member', 'athlete', 'organizer', 'admin', 'superadmin', 'staff'])) {
                                $u->assignRole($memberRole);
                            }
                        }
                    }
                }
            }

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

            if (Schema::hasTable('school_extracurriculars') && Schema::hasTable('school_extracurricular_appointments')) {
                $ekskulIds = DB::table('school_extracurriculars')->where('community_id', $locked->id)->pluck('id')->all();
                if (! empty($ekskulIds)) {
                    DB::table('school_extracurricular_appointments')
                        ->whereIn('school_extracurricular_id', $ekskulIds)
                        ->whereNull('ended_at')
                        ->whereIn('status', ['pending', 'active'])
                        ->update([
                            'status' => 'inactive',
                            'ended_at' => today(),
                            'updated_at' => now(),
                        ]);
                }
            }

            $invitations = CommunityInvitation::where('community_id', $locked->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'revoked',
                    'updated_at' => now(),
                ]);

            $linkPages = 0;
            if (Schema::hasTable('community_link_pages')) {
                $pages = DB::table('community_link_pages')->where('community_id', $locked->id)->get(['id', 'handle']);
                foreach ($pages as $page) {
                    if (! str_starts_with((string) $page->handle, 'del-'.$page->id.'-')) {
                        DB::table('community_link_pages')->where('id', $page->id)->update([
                            'handle' => 'del-'.$page->id.'-'.Str::lower(Str::random(6)),
                            'status' => 'draft',
                            'is_primary' => false,
                            'updated_at' => now(),
                        ]);
                        $linkPages++;
                    }
                }
            }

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
                'link_pages' => $linkPages,
                'npsn_released' => $npsnReleased,
                'slug_released' => $slugReleased,
            ];
        });
    }
}
