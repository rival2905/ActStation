<?php

declare(strict_types=1);

namespace App\Modules\Community\Http\Controllers\Panel;

use App\Modules\Community\Http\Requests\Panel\PanelInvitationRequest;
use App\Modules\Community\Models\CommunityInvitation;
use App\Modules\Community\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InvitationController extends PanelBaseController
{
    public function __construct(
        protected InvitationService $invitationService
    ) {}

    public function store(PanelInvitationRequest $request): RedirectResponse
    {
        $community = $this->currentCommunity($request);
        $this->authorize('update', $community);

        $data = $request->validated();
        if (! empty($data['expires_days']) && empty($data['expires_at'])) {
            $data['expires_at'] = now()->addDays((int) $data['expires_days']);
        }

        $result = $this->invitationService->createInvitation(
            $community,
            $data,
            $request->user()
        );

        $isCoachInvite = ($data['invite_type'] ?? 'athlete') === 'coach';
        $inviteUrl = $isCoachInvite
            ? route('coach-invitations.public.show', $result['plain_token'])
            : url('/invite/'.$result['plain_token']);

        return redirect()
            ->route($isCoachInvite ? 'panel.coaches.index' : 'panel.athletes.index')
            ->with('success', $isCoachInvite ? 'Link undangan pelatih & tenaga pendukung berhasil dibuat.' : 'Link undangan berhasil dibuat.')
            ->with('invite_url', $inviteUrl)
            ->with('plain_token', $result['plain_token']);
    }

    public function revoke(Request $request, CommunityInvitation $invitation): RedirectResponse
    {
        $community = $this->currentCommunity($request);
        $this->authorize('update', $community);
        $this->assertBelongsToCommunity($community, $invitation->community_id);

        $isCoachInvite = $invitation->invite_type === 'coach';
        $this->invitationService->revokeInvitation($invitation);

        return redirect()
            ->route($isCoachInvite ? 'panel.coaches.index' : 'panel.athletes.index')
            ->with('success', 'Undangan berhasil dicabut.');
    }
}
