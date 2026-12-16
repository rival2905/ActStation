@extends('layouts.panel')

@section('title', 'Short URL — ActStation')

@section('content')
<div class="card mb-3 border-primary-subtle">
    <div class="card-header bg-body-tertiary py-3">
        <div class="d-flex align-items-start gap-2">
            <span class="avatar avatar-l bg-subtle-primary rounded d-flex align-items-center justify-content-center flex-shrink-0">
                <span class="fas fa-compress-alt text-primary fs-9"></span>
            </span>
            <div>
                <h1 class="fs-7 mb-1">Short URL</h1>
                <p class="text-muted fs-10 mb-0">Buat link pendek yang rapi untuk dibagikan ke peserta, anggota komunitas, atau media sosial. Siapa pun yang memiliki link dapat membukanya tanpa login.</p>
            </div>
        </div>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('panel.short-links.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-12 col-lg-7">
                    <label class="form-label fw-semi-bold" for="destination">URL tujuan <span class="text-danger">*</span></label>
                    <input class="form-control @error('destination') is-invalid @enderror" style="min-height:44px" id="destination" name="destination" type="url" maxlength="2048" required placeholder="https://actstation.net/events/..." value="{{ is_string(old('destination')) ? old('destination') : '' }}" aria-describedby="short-link-help @error('destination') short-link-error @enderror" @error('destination') aria-invalid="true" @enderror>
                    @error('destination')
                        <p class="invalid-feedback d-block mb-0" id="short-link-error">{{ $message }}</p>
                    @enderror
                    <div class="form-text fs-11" id="short-link-help">Gunakan URL HTTP atau HTTPS. Jangan masukkan tautan berisi token atau data pribadi.</div>
                </div>

                <div class="col-12 col-lg-5">
                    <label class="form-label fw-semi-bold" for="alias">Alias kustom (opsional)</label>
                    <div class="input-group">
                        <span class="input-group-text fs-10 text-600" id="alias-prefix">{{ rtrim(url('/s'), '/') }}/</span>
                        <input class="form-control @error('alias') is-invalid @enderror" style="min-height:44px" id="alias" name="alias" type="text" minlength="3" maxlength="16" pattern="{{ \App\Modules\Community\Models\ShortLink::CODE_PATTERN }}" autocapitalize="none" spellcheck="false" placeholder="daftar-tim" value="{{ is_string(old('alias')) ? old('alias') : '' }}" aria-describedby="alias-prefix alias-help @error('alias') alias-error @enderror" @error('alias') aria-invalid="true" @enderror>
                    </div>
                    @error('alias')
                        <p class="invalid-feedback d-block mb-0" id="alias-error">{{ $message }}</p>
                    @enderror
                    <div class="form-text fs-11" id="alias-help">3–16 karakter: huruf kecil, angka, atau tanda hubung di tengah. Kosongkan untuk kode otomatis.</div>
                </div>
            </div>

            <div class="mt-3 pt-3 border-top d-flex justify-content-end">
                <button class="btn btn-primary" style="min-height:44px" type="submit">
                    <span class="fas fa-plus me-1"></span>Buat Link Pendek
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-body-tertiary py-2 px-3 d-flex justify-content-between align-items-center">
        <h2 class="fs-9 mb-0">Link Pendek Saya</h2>
        <span class="badge badge-subtle-primary fs-11">{{ $links->total() }} Link</span>
    </div>
    <div class="card-body">
        <div class="visually-hidden" id="short-link-feedback" role="status"></div>
        @forelse($links as $link)
            @php($shortUrl = route('short-links.follow', $link->code))
            <div class="border rounded p-3 bg-body-tertiary mb-2">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="fw-bold text-primary text-break fs-10" id="short-link-{{ $link->code }}">{{ $shortUrl }}</span>
                            <a href="{{ $shortUrl }}" target="_blank" rel="noopener noreferrer" class="text-600 fs-11 text-decoration-none" title="Buka link di tab baru">
                                <span class="fas fa-external-link-alt"></span>
                            </a>
                        </div>
                        <div class="fs-11 text-600 text-break mt-1">
                            <span class="fas fa-arrow-right me-1 text-400"></span>Tujuan: {{ $link->destination }}
                        </div>
                        @if($link->created_at)
                            <div class="fs-11 text-500 mt-1">Dibuat {{ $link->created_at->diffForHumans() }}</div>
                        @endif
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                        <button class="btn btn-sm btn-outline-primary" style="min-height:38px" type="button" data-copy-link="{{ $link->code }}">
                            <span class="fas fa-copy me-1"></span>Salin
                        </button>
                        <form method="POST" action="{{ route('panel.short-links.destroy', $link->code) }}" data-revoke-link class="m-0">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" style="min-height:38px" type="submit">
                                <span class="fas fa-trash-alt me-1"></span>Nonaktifkan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-4 text-600">
                <span class="fas fa-compress-alt fs-6 d-block mb-2 text-400"></span>
                <p class="mb-0 fs-10">Belum ada link pendek.</p>
            </div>
        @endforelse
        @if($links->hasPages())
            <div class="mt-3">{{ $links->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-copy-link]').forEach(button => {
        button.addEventListener('click', async () => {
            const address = document.getElementById(`short-link-${button.dataset.copyLink}`);
            const originalHtml = button.innerHTML;
            let message = 'Link disalin';
            try {
                await navigator.clipboard.writeText(address.textContent.trim());
            } catch {
                const range = document.createRange();
                range.selectNodeContents(address);
                window.getSelection().removeAllRanges();
                window.getSelection().addRange(range);
                message = 'Salin manual';
            }
            button.textContent = message;
            document.getElementById('short-link-feedback').textContent = message;
            setTimeout(() => { button.innerHTML = originalHtml; }, 2000);
        });
    });
    document.querySelectorAll('[data-revoke-link]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm('Nonaktifkan link ini? Link yang sudah dibagikan tidak akan berfungsi lagi.')) event.preventDefault();
        });
    });
</script>
@endpush
