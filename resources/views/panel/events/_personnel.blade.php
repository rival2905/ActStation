@php
    $personnelSelected = old('personnel', $personnelSelected ?? []);
    $selectedPersonnelKeys = collect($personnelSelected)->map(fn ($p) => $p['user_id'].':'.$p['role_id'])->all();
    $personnelIndex = 0;
@endphp
<section class="card mb-0" data-personnel-section>
    <div class="card-header bg-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 py-3">
        <div class="d-flex align-items-start gap-2">
            <span class="avatar avatar-m bg-subtle-warning rounded d-flex align-items-center justify-content-center flex-shrink-0">
                <span class="fas fa-user-tie text-warning fs-10"></span>
            </span>
            <div>
                <h6 class="mb-0">Pelatih &amp; Tenaga Pendukung</h6>
                <p class="fs-11 text-muted mb-0">Terpisah dari kuota atlet. Satu orang boleh mengisi beberapa peran sesuai aturan panitia.</p>
            </div>
        </div>
        @if($personnelEditableDraft ?? false)
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <button type="button" class="btn btn-sm btn-primary" data-registration-add-personnel aria-expanded="false" @disabled(empty($personnelOptions['requirements']))>
                    <span class="fas fa-user-plus me-1"></span>Tambah Coach / Tenaga Pendukung
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary" data-registration-personnel-invite-link @disabled(empty($personnelOptions['requirements']))>
                    <span class="fas fa-link me-1"></span>Link Roster Pelatih &amp; Tenaga Pendukung
                </button>
            </div>
        @endif
    </div>
    <div class="card-body">
        @if($personnelEditableDraft ?? false)
        @php
            $initialPersonnelInviteUrl = isset($activeDraft) && $activeDraft && isset($draftInviteUrls[(string) $activeDraft->id]['personnel'])
                ? $draftInviteUrls[(string) $activeDraft->id]['personnel']
                : null;
        @endphp
        <div class="input-group input-group-sm mb-2">
            <input type="url" class="form-control bg-body" id="registration-personnel-invitation-url" aria-label="Link roster tenaga pendukung" value="{{ $initialPersonnelInviteUrl ?? '' }}" readonly @if(! $initialPersonnelInviteUrl) hidden @endif>
            <button type="button" class="btn btn-outline-primary" data-registration-copy-personnel-invitation @if(! $initialPersonnelInviteUrl) hidden @endif>
                <span class="fas fa-copy me-1"></span>Salin Link
            </button>
        </div>
        <div id="registration-personnel-invitation-message" class="fs-11 mb-2" role="status" aria-live="polite"></div>
        <p class="text-muted fs-11 mb-3">Anggota aktif dari daftar Pelatih &amp; Tenaga Pendukung serta pengurus aktif dapat dipilih. Pengajuan baru lewat link dapat langsung disetujui di bawah ini.</p>
        @if(! empty($personnelOptions['pending']) && isset($event, $activeDraft) && $activeDraft)
            <div class="alert alert-warning p-3 mb-3" data-personnel-pending-box>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                    <strong class="fs-10"><span class="fas fa-user-clock me-1" aria-hidden="true"></span>Menunggu Persetujuan Anda ({{ count($personnelOptions['pending']) }})</strong>
                    <span class="fs-11 text-muted">Klik Setujui agar langsung aktif &amp; masuk roster tim ini.</span>
                </div>
                <div class="d-flex flex-column gap-2">
                    @foreach($personnelOptions['pending'] as $pendingCoach)
                        <div class="border rounded bg-body p-2 d-flex flex-wrap align-items-center justify-content-between gap-2" data-personnel-pending-row="{{ $pendingCoach['id'] }}">
                            <div class="fs-10">
                                <span class="fw-bold">{{ $pendingCoach['name'] }}</span>
                                <span class="badge badge-subtle-primary ms-1">{{ $pendingCoach['role_name'] }}</span>
                                @if(! empty($pendingCoach['email']))
                                    <div class="fs-11 text-muted">{{ $pendingCoach['email'] }}</div>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-success" data-personnel-decide="approve" data-personnel-decide-url="{{ route('panel.registration-drafts.personnel-requests.decide', [$event->slug, $activeDraft->id, $pendingCoach['id']]) }}">
                                    <span class="fas fa-check me-1" aria-hidden="true"></span>Setujui &amp; Masuk Roster
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-personnel-decide="reject" data-personnel-decide-url="{{ route('panel.registration-drafts.personnel-requests.decide', [$event->slug, $activeDraft->id, $pendingCoach['id']]) }}">
                                    <span class="fas fa-times me-1" aria-hidden="true"></span>Tolak
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div id="personnel-pending-feedback" class="fs-11 mt-2" role="status" aria-live="polite"></div>
            </div>
        @endif
        @endif
        @if(! empty($personnelOptions['requirements']))
        <div class="row g-3">
        @foreach(($personnelOptions['requirements'] ?? []) as $requirement)
        <div class="col-12 col-md-6">
        <fieldset class="border rounded p-3 h-100 bg-body-tertiary" data-personnel-role="{{ $requirement['role_id'] }}" data-min="{{ $requirement['min'] }}" data-max="{{ $requirement['max'] }}" data-role-name="{{ $requirement['name'] }}" data-role-code="{{ $requirement['role_code'] ?? '' }}" data-license-allowed="{{ !empty($requirement['license_allowed']) ? '1' : '0' }}">
            <legend class="fs-10 fw-bold float-none w-auto px-2 mb-2">
                {{ $requirement['name'] }}
                <span class="badge {{ $requirement['min'] > 0 ? 'badge-subtle-danger' : 'badge-subtle-secondary' }} ms-1">{{ $requirement['min'] > 0 ? 'Wajib' : 'Opsional' }} ({{ $requirement['min'] }}–{{ $requirement['max'] }})</span>
                <span class="text-muted fw-normal ms-1" data-personnel-count></span>
            </legend>
            @forelse(($personnelOptions['people'] ?? []) as $person)
                @php($selected = in_array($person['user_id'].':'.$requirement['role_id'], $selectedPersonnelKeys, true))
                @php($stagedLicense = $activeDraft?->files['personnel_licenses'][$person['user_id']][$requirement['role_id']] ?? null)
                <div class="border rounded bg-body px-3 py-2 mb-2" data-personnel-choice>
                    <div class="form-check mb-0">
                        <input class="form-check-input personnel-role-check" type="checkbox" id="personnel-{{ $personnelIndex }}" data-user-id="{{ $person['user_id'] }}" data-role-id="{{ $requirement['role_id'] }}" data-person-name="{{ $person['name'] }}" name="personnel[{{ $personnelIndex }}][user_id]" value="{{ $person['user_id'] }}" @checked($selected)>
                        <input class="personnel-role-value" type="hidden" name="personnel[{{ $personnelIndex }}][role_id]" value="{{ $requirement['role_id'] }}" @disabled(!$selected)>
                        <label class="form-check-label fs-10 fw-semi-bold" for="personnel-{{ $personnelIndex }}">
                            {{ $person['name'] }}
                            @if($person['is_official'])<span class="badge badge-subtle-info ms-1 fw-normal">Pengurus</span>@endif
                        </label>
                    </div>
                    @if(!empty($requirement['license_allowed']))
                        <div class="mt-2 pt-2 border-top personnel-license-group" data-license-for="{{ $person['user_id'] }}:{{ $requirement['role_id'] }}" style="display: {{ $selected ? 'block' : 'none' }};">
                            <label class="form-label fs-11 text-muted mb-1" for="personnel_license_{{ $person['user_id'] }}_{{ $requirement['role_id'] }}">
                                <span class="fas fa-id-card me-1"></span>Foto Lisensi (Opsional, Maks. 1 MB, JPG/PNG/WebP)
                            </label>
                            <input type="file"
                                   class="form-control form-control-sm personnel-license-input"
                                   id="personnel_license_{{ $person['user_id'] }}_{{ $requirement['role_id'] }}"
                                   name="personnel_licenses[{{ $person['user_id'] }}][{{ $requirement['role_id'] }}]"
                                   accept="image/jpeg,image/png,image/webp"
                                   data-user-id="{{ $person['user_id'] }}"
                                   data-role-id="{{ $requirement['role_id'] }}"
                                   @disabled(!$selected)>
                            @if($stagedLicense)
                                <div class="staged-file-badge mt-1 fs-11 text-success d-flex align-items-center">
                                    <span class="fas fa-check-circle me-1"></span><span>Tersimpan di server: <strong>{{ $stagedLicense['name'] ?? 'Lisensi' }}</strong> ({{ round(($stagedLicense['size'] ?? 0) / 1024) }} KB)</span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
                @php($personnelIndex++)
            @empty
                <p class="text-muted fs-10 mb-0">Belum ada anggota pendukung/pengurus aktif yang dapat dipilih.</p>
            @endforelse
        </fieldset>
        </div>
        @endforeach
        </div>
        @else
            <p class="text-muted fs-10 mb-0">Panitia belum mengaktifkan peran tenaga pendukung untuk event ini.</p>
        @endif
    </div>
</section>
@push('scripts')
<script>
document.addEventListener('click', async event => {
    const btn = event.target.closest('[data-personnel-decide]');
    if (!btn) return;
    const action = btn.dataset.personnelDecide;
    const url = btn.dataset.personnelDecideUrl;
    if (!url || !action) return;
    if (action === 'reject' && !confirm('Tolak pengajuan pelatih/tenaga pendukung ini?')) return;

    const row = btn.closest('[data-personnel-pending-row]');
    const buttons = row ? [...row.querySelectorAll('button')] : [btn];
    buttons.forEach(b => { b.disabled = true; });
    const feedback = document.getElementById('personnel-pending-feedback');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content
        || document.getElementById('registration-form')?.getAttribute('data-csrf-token')
        || '';

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ action }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            if (feedback) {
                feedback.className = 'fs-11 mt-2 text-danger fw-semi-bold';
                feedback.textContent = data.message || 'Gagal memproses pengajuan.';
            }
            buttons.forEach(b => { b.disabled = false; });
            return;
        }
        if (feedback) {
            feedback.className = 'fs-11 mt-2 text-success fw-semi-bold';
            feedback.textContent = data.message || 'Keputusan tersimpan. Memuat ulang daftar...';
        }
        const nextUrl = new URL(window.location.href);
        nextUrl.searchParams.set('step', 'roster');
        window.location.replace(nextUrl.toString());
    } catch (e) {
        if (feedback) {
            feedback.className = 'fs-11 mt-2 text-danger fw-semi-bold';
            feedback.textContent = 'Koneksi terputus saat memproses pengajuan.';
        }
        buttons.forEach(b => { b.disabled = false; });
    }
});

document.addEventListener('change', event => {
    if (event.target.matches('.personnel-role-check')) {
        const choice = event.target.closest('[data-personnel-choice]');
        const role = choice?.querySelector('.personnel-role-value');
        if (role) role.disabled = !event.target.checked;
        const licGroup = choice?.querySelector('.personnel-license-group');
        if (licGroup) {
            licGroup.style.display = event.target.checked ? 'block' : 'none';
            const licInput = licGroup.querySelector('.personnel-license-input');
            if (licInput) {
                licInput.disabled = !event.target.checked;
                if (!event.target.checked) {
                    licInput.value = '';
                }
            }
        }
    }
});
</script>
@endpush
