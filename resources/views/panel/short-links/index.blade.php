@extends('layouts.panel')

@section('title', 'Short URL — ActStation')

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <h1 class="h5">Short URL</h1>
        <p class="text-body-secondary">Buat link pendek untuk dibagikan. Siapa pun yang punya link dapat membukanya tanpa login.</p>
        <form method="POST" action="{{ route('panel.short-links.store') }}">
            @csrf
            <label class="form-label" for="destination">URL tujuan</label>
            <input class="form-control @error('destination') is-invalid @enderror" style="min-height:44px" id="destination" name="destination" type="url" maxlength="2048" required placeholder="https://contoh.com/pendaftaran" value="{{ is_string(old('destination')) ? old('destination') : '' }}" aria-describedby="short-link-help @error('destination') short-link-error @enderror" @error('destination') aria-invalid="true" @enderror>
            @error('destination')
                <p class="invalid-feedback d-block mb-0" id="short-link-error">{{ $message }}</p>
            @enderror
            <div class="form-text" id="short-link-help">Gunakan URL HTTP atau HTTPS. Jangan masukkan tautan berisi token atau data pribadi.</div>

            <label class="form-label mt-3" for="alias">Alias kustom (opsional)</label>
            <div class="input-group">
                <span class="input-group-text" id="alias-prefix">/s/</span>
                <input class="form-control @error('alias') is-invalid @enderror" style="min-height:44px" id="alias" name="alias" type="text" minlength="3" maxlength="16" pattern="{{ \App\Modules\Community\Models\ShortLink::CODE_PATTERN }}" autocapitalize="none" spellcheck="false" placeholder="daftar-turnamen" value="{{ is_string(old('alias')) ? old('alias') : '' }}" aria-describedby="alias-prefix alias-help @error('alias') alias-error @enderror" @error('alias') aria-invalid="true" @enderror>
            </div>
            @error('alias')
                <p class="invalid-feedback d-block mb-0" id="alias-error">{{ $message }}</p>
            @enderror
            <div class="form-text" id="alias-help">Gunakan 3–16 karakter: huruf kecil, angka, atau tanda hubung di tengah. Kosongkan untuk kode otomatis.</div>
            <button class="btn btn-primary mt-3" style="min-height:44px" type="submit">Buat Link Pendek</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h6 mb-3">Link Pendek Saya</h2>
        <div class="visually-hidden" id="short-link-feedback" role="status"></div>
        @forelse($links as $link)
            @php($shortUrl = route('short-links.follow', $link->code))
            <div class="border-top py-3">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="fw-semi-bold text-break" id="short-link-{{ $link->code }}">{{ $shortUrl }}</span>
                    <button class="btn btn-sm btn-outline-primary" style="min-height:44px" type="button" data-copy-link="{{ $link->code }}">Salin</button>
                    <form method="POST" action="{{ route('panel.short-links.destroy', $link->code) }}" data-revoke-link>
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" style="min-height:44px" type="submit">Nonaktifkan</button>
                    </form>
                </div>
                <div class="small text-body-secondary text-break mt-1">Tujuan: {{ $link->destination }}</div>
            </div>
        @empty
            <p class="text-body-secondary mb-0">Belum ada link pendek.</p>
        @endforelse
        {{ $links->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-copy-link]').forEach(button => {
        button.addEventListener('click', async () => {
            const address = document.getElementById(`short-link-${button.dataset.copyLink}`);
            let message = 'Link disalin';
            try {
                await navigator.clipboard.writeText(address.textContent);
            } catch {
                const range = document.createRange();
                range.selectNodeContents(address);
                window.getSelection().removeAllRanges();
                window.getSelection().addRange(range);
                message = 'Salin manual';
            }
            button.textContent = message;
            document.getElementById('short-link-feedback').textContent = message;
        });
    });
    document.querySelectorAll('[data-revoke-link]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm('Nonaktifkan link ini? Link yang sudah dibagikan tidak akan berfungsi lagi.')) event.preventDefault();
        });
    });
</script>
@endpush
