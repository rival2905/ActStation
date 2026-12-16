<?php

declare(strict_types=1);

namespace App\Modules\Community\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Models\CommunityCoach;
use App\Modules\Community\Models\CommunityInvitation;
use App\Modules\Community\Models\SportsPersonnelRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class CoachInvitationController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $invitation = $this->resolveCoachInvitation($token);
        $personnelRoles = SportsPersonnelRole::where('is_active', true)->orderBy('sort_order')->get();

        $existingPendingOrActive = null;
        if (Auth::check()) {
            $existingPendingOrActive = CommunityCoach::with('personnelRole')
                ->where('community_id', $invitation->community_id)
                ->where('user_id', Auth::id())
                ->whereNull('ended_at')
                ->whereIn('status', ['pending', 'active'])
                ->get();
        }

        return view('public.invitations.coach', [
            'invitation' => $invitation,
            'community' => $invitation->community,
            'token' => $token,
            'personnelRoles' => $personnelRoles,
            'existingMemberships' => $existingPendingOrActive ?? collect(),
        ]);
    }

    public function loginRedirect(Request $request, string $token): RedirectResponse
    {
        $this->resolveCoachInvitation($token);
        $request->session()->put('url.intended', route('coach-invitations.public.show', $token));

        return redirect()->route('panel.login');
    }

    public function join(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->resolveCoachInvitation($token);
        $user = $request->user();
        abort_unless($user && $user->is_active, 403);

        $validated = $request->validate([
            'sports_personnel_role_id' => ['required', 'integer', Rule::exists('sports_personnel_roles', 'id')->where('is_active', true)],
            'gender_scope' => ['required', 'in:all,male,female'],
            'license' => ['nullable', 'string', 'max:100'],
        ], [
            'sports_personnel_role_id.required' => 'Pilih peran pelatih / tenaga pendukung.',
        ]);

        $this->attachCoachFromInvitation($invitation, $user, $validated);

        return redirect()
            ->route('coach-invitations.public.show', $token)
            ->with('success', 'Pengajuan bergabung sebagai pelatih/tenaga pendukung berhasil dikirim! Tunggu persetujuan pengurus komunitas.');
    }

    public function registerAndJoin(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->resolveCoachInvitation($token);

        if (! in_array($request->input('contact_website'), [null, ''], true)) {
            return back()->withErrors(['email' => 'Verifikasi keamanan tidak berhasil.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
            'sports_personnel_role_id' => ['required', 'integer', Rule::exists('sports_personnel_roles', 'id')->where('is_active', true)],
            'gender_scope' => ['required', 'in:all,male,female'],
            'license' => ['nullable', 'string', 'max:100'],
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Silakan klik "Sudah Punya Akun? Masuk & Lanjutkan".',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = DB::transaction(function () use ($invitation, $validated): User {
            $memberRole = Role::firstOrCreate(['name' => 'member', 'guard_name' => 'web'], ['panel_access' => 'external']);
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'phone_number' => trim($validated['phone_number']),
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);
            $user->assignRole($memberRole);

            $this->attachCoachFromInvitation($invitation, $user, $validated);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('coach-invitations.public.show', $token)
            ->with('success', 'Akun berhasil dibuat dan pengajuan bergabung sebagai pelatih/tenaga pendukung telah dikirim! Tunggu persetujuan pengurus komunitas.');
    }

    private function resolveCoachInvitation(string $token): CommunityInvitation
    {
        $hash = hash('sha256', $token);
        $invitation = CommunityInvitation::with('community')
            ->where('token', $hash)
            ->where('invite_type', 'coach')
            ->first();

        if (! $invitation || ! $invitation->community || ! $invitation->community->is_active) {
            abort(404, 'Tautan undangan pelatih tidak ditemukan atau sudah tidak berlaku.');
        }

        if ($invitation->status === 'revoked' || $invitation->status === 'expired') {
            abort(410, 'Tautan undangan pelatih sudah dicabut atau kedaluwarsa.');
        }

        if ($invitation->expires_at && $invitation->expires_at->isPast()) {
            abort(410, 'Tautan undangan pelatih sudah kedaluwarsa.');
        }

        if ($invitation->is_global && $invitation->max_registrations !== null && $invitation->registrations_count >= $invitation->max_registrations) {
            abort(410, 'Kuota penggunaan tautan undangan ini sudah penuh.');
        }

        return $invitation;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function attachCoachFromInvitation(CommunityInvitation $invitation, User $user, array $data): void
    {
        DB::transaction(function () use ($invitation, $user, $data): void {
            $lockedInvitation = CommunityInvitation::whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            $exists = CommunityCoach::query()
                ->where('community_id', $lockedInvitation->community_id)
                ->where('user_id', $user->id)
                ->where('sports_personnel_role_id', (int) $data['sports_personnel_role_id'])
                ->whereNull('ended_at')
                ->whereIn('status', ['pending', 'active'])
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'sports_personnel_role_id' => 'Anda sudah terdaftar atau sedang menunggu persetujuan pada peran tersebut di komunitas ini.',
                ]);
            }

            CommunityCoach::create([
                'community_id' => $lockedInvitation->community_id,
                'user_id' => $user->id,
                'sports_personnel_role_id' => (int) $data['sports_personnel_role_id'],
                'gender_scope' => $data['gender_scope'] ?? 'all',
                'license' => ! empty($data['license']) ? trim((string) $data['license']) : null,
                'status' => 'pending',
                'started_at' => now()->toDateString(),
            ]);

            $lockedInvitation->increment('registrations_count');
        });
    }
}
