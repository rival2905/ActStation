<?php

declare(strict_types=1);

namespace App\Modules\Community\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Http\Requests\Panel\SchoolRegistrationRequest;
use App\Modules\Community\Models\SchoolRegistration;
use App\Modules\Community\Services\SchoolOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SchoolRegistrationController extends Controller
{
    public function show(Request $request, int $registration, SchoolOnboardingService $service): View
    {
        abort_unless((bool) $request->user()?->is_active, 403);
        $record = $service->owned($registration, $request->user());
        $logoPath = $record->community?->logo;
        $hasValidLogo = is_string($logoPath)
            && $logoPath !== ''
            && ! str_contains($logoPath, ':')
            && ! str_ends_with(strtolower($logoPath), '.tmp')
            && Storage::disk('public')->exists($logoPath);

        return view('panel.school_registrations.show', [
            'registration' => $record,
            'hasValidLogo' => $hasValidLogo,
            'resumeUrl' => $service->resolveEventResumptionUrl($registration),
            ...$service->authorityWorkspace($record, $request->user()),
        ]);
    }

    public function requestVerification(Request $request, int $registration, SchoolOnboardingService $service): RedirectResponse
    {
        abort_unless((bool) $request->user()?->is_active, 403);
        $service->requestCommunityVerification($registration, $request->user());

        return redirect()->route('panel.school-registrations.show', $registration)->with('success', 'Pengajuan verifikasi legalitas dikirim untuk pemeriksaan admin.');
    }

    public function verify(Request $request, int $registration, SchoolOnboardingService $service): View
    {
        $user = $request->user();
        if ($user !== null) {
            abort_unless((bool) $user->is_active, 403);
        }

        $record = $service->resolveForEmailVerification($registration, (string) $request->query('token', ''));

        return view('panel.school_registrations.verify', [
            'registration' => $record,
            'verified' => false,
            'usePanelLayout' => $this->usesPanelLayout($user),
        ]);
    }

    public function consume(SchoolRegistrationRequest $request, int $registration, SchoolOnboardingService $service): RedirectResponse|View
    {
        $user = $request->user();
        $service->consumeEmailVerification($registration, $request->validated('token'), $user);

        $record = SchoolRegistration::with(['community', 'user'])->findOrFail($registration);
        $usePanelLayout = $this->usesPanelLayout($user);

        if ($user && (int) $user->id === (int) $record->user_id && $usePanelLayout) {
            return redirect()->route('panel.school-registrations.show', $registration)->with('success', 'Email sekolah terkonfirmasi! Fitur panel komunitas kini terbuka. Harap tetap lengkapi berkas bukti kewenangan untuk pemeriksaan admin.');
        }

        return view('panel.school_registrations.verify', [
            'registration' => $record,
            'verified' => true,
            'usePanelLayout' => $usePanelLayout,
        ]);
    }

    public function resend(Request $request, int $registration, SchoolOnboardingService $service): RedirectResponse
    {
        abort_unless((bool) $request->user()?->is_active, 403);
        $service->resendVerificationEmail($registration, $request->user());

        return back()->with('success', 'Permintaan pengiriman verifikasi dicatat. Periksa status pengiriman email bila belum diterima.');
    }

    public function updateEmail(Request $request, int $registration, SchoolOnboardingService $service): RedirectResponse
    {
        abort_unless((bool) $request->user()?->is_active, 403);

        $validated = $request->validate([
            'contact_email' => ['required', 'string', 'email:rfc', 'max:255'],
        ], [
            'contact_email.required' => 'Alamat email resmi sekolah wajib diisi.',
            'contact_email.email' => 'Format alamat email resmi sekolah tidak valid.',
        ]);

        $service->updatePendingEmail($registration, $request->user(), $validated['contact_email']);

        return back()->with('success', 'Email resmi sekolah diperbarui dan tautan verifikasi baru telah dikirim.');
    }

    public function evidence(SchoolRegistrationRequest $request, int $registration, SchoolOnboardingService $service): RedirectResponse
    {
        $service->storeEvidence($registration, $request->user(), $request->file('evidence'));

        return back()->with('success', 'Bukti kewenangan tersimpan untuk pemeriksaan admin.');
    }

    public function logo(SchoolRegistrationRequest $request, int $registration, SchoolOnboardingService $service): RedirectResponse
    {
        $service->updateLogo($registration, $request->user(), $request->file('logo'));

        return back()->with('success', 'Logo sekolah berhasil diperbarui.');
    }

    public function index(Request $request): View
    {
        abort_unless((bool) ($request->user()?->is_active && $request->user()->can('community.verify')), 403);

        return view('panel.school_registrations.review', [
            'registrations' => SchoolRegistration::latest()->paginate(20),
        ]);
    }

    public function review(SchoolRegistrationRequest $request, int $registration, SchoolOnboardingService $service): RedirectResponse
    {
        $service->reviewRegistration($registration, $request->user(), $request->validated('action') === 'approve', $request->validated('reason'));

        return back()->with('success', 'Keputusan kewenangan sekolah tersimpan.');
    }

    public function download(Request $request, int $registration, SchoolOnboardingService $service): mixed
    {
        return $service->downloadEvidence($registration, $request->user());
    }

    private function usesPanelLayout(?User $user): bool
    {
        return (bool) ($user && $user->roles->contains(fn ($role) => in_array($role->panel_access, ['external', 'both'], true)));
    }
}
