@php
    $documentOwnerId = $documentOwnerId ?? 'team';
    $hasPreviewable = collect($documents)->contains(fn ($document) => $document['exists'] && $document['download_url']);
    $colClass = ($compactGrid ?? false) ? 'col-12 col-md-6' : 'col-12';
    $presetReasons = [
        'Foto buram / tidak terbaca',
        'Data tidak sesuai identitas',
        'Dokumen terpotong',
        'Dokumen tidak berlaku',
    ];
@endphp
<div data-inspection-documents data-document-owner="{{ $documentOwner ?? 'Dokumen Tim' }}">
    @if($hasPreviewable)
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <button type="button" class="btn btn-xs btn-falcon-primary" data-preview-all data-bs-toggle="modal" data-bs-target="#inspection-document-modal">
                <span class="fas fa-images me-1" aria-hidden="true"></span>Lihat semua dokumen
            </button>
        </div>
    @endif

    @if(count($documents))
        <div class="row g-2" data-doc-grid>
            @foreach($documents as $document)
                @php
                    $statusLabel = match($document['status']) {
                        'verified' => 'Terverifikasi',
                        'rejected' => 'Ditolak',
                        'missing' => 'Belum tersedia',
                        default => 'Menunggu pemeriksaan',
                    };
                    $statusColor = match($document['status']) {
                        'verified' => 'success',
                        'rejected' => 'danger',
                        'missing' => 'secondary',
                        default => 'warning',
                    };
                    $showRejectBox = old('version') === $document['version'] || $document['status'] === 'rejected';
                    $noteText = old('version') === $document['version'] ? (string) old('notes') : (string) ($document['notes'] ?? '');
                @endphp
                <div class="{{ $colClass }}" data-doc-col data-original-index="{{ $loop->index }}">
                    <div id="inspection-document-{{ $documentOwnerId }}-{{ $document['code'] }}"
                        class="border rounded p-2 px-3 h-100 bg-body border-start border-3 border-{{ $statusColor }} {{ $document['status'] === 'verified' ? 'opacity-75' : '' }}"
                        style="scroll-margin-top:6rem"
                        tabindex="-1"
                        data-doc-item
                        data-doc-owner="{{ $documentOwnerId }}"
                        data-doc-code="{{ $document['code'] }}"
                        data-doc-status="{{ $document['status'] }}"
                        data-doc-name="{{ $document['name'] }}"
                        data-doc-owner-label="{{ $documentOwner ?? 'Dokumen Tim' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <div class="fw-semi-bold fs-10 text-900 text-break">{{ $document['name'] }}</div>
                                <span class="badge rounded-pill badge-subtle-{{ $statusColor }} fs-11 mt-1" data-doc-status-badge>{{ $statusLabel }}</span>
                            </div>
                        </div>

                        <div class="small text-danger bg-danger-subtle rounded px-2 py-1 mt-2 fs-11 {{ $document['notes'] ? '' : 'd-none' }}" data-doc-notes-display>
                            <span class="fas fa-comment-alt me-1" aria-hidden="true"></span>Catatan: <span data-doc-notes-text>{{ $document['notes'] }}</span>
                        </div>

                        @if($document['exists'] && $document['download_url'])
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                                <button type="button"
                                    class="btn btn-xs btn-falcon-info"
                                    data-document-preview
                                    data-document-name="{{ $document['name'] }}"
                                    data-download-url="{{ $document['download_url'] }}"
                                    data-document-status="{{ $document['status'] }}"
                                    data-document-notes="{{ $document['notes'] ?? '' }}"
                                    data-document-code="{{ $document['code'] }}"
                                    data-document-owner-id="{{ $documentOwnerId }}"
                                    @if($kind === 'participant' && $canReview && $document['review_url'])
                                        data-review-url="{{ $document['review_url'] }}"
                                        data-document-version="{{ $document['version'] }}"
                                    @endif
                                    data-bs-toggle="modal"
                                    data-bs-target="#inspection-document-modal">
                                    <span class="fas fa-eye me-1" aria-hidden="true"></span>Lihat dokumen
                                </button>
                                <a href="{{ $document['download_url'] }}" class="btn btn-xs btn-falcon-default">
                                    <span class="fas fa-download me-1" aria-hidden="true"></span>Unduh dokumen
                                </a>
                            </div>
                        @else
                            <div class="fs-11 text-muted mt-2">
                                <span class="fas fa-exclamation-circle me-1" aria-hidden="true"></span>Berkas belum diunggah oleh peserta.
                            </div>
                        @endif

                        @if($kind === 'participant' && $canReview && $document['exists'] && $document['review_url'])
                            <form method="POST"
                                action="{{ $document['review_url'] }}"
                                class="mt-2 pt-2 border-top"
                                data-document-review
                                data-doc-owner="{{ $documentOwnerId }}"
                                data-doc-code="{{ $document['code'] }}">
                                @csrf
                                <input type="hidden" name="version" value="{{ $document['version'] }}">
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    <button class="btn btn-xs {{ $document['status'] === 'verified' ? 'btn-outline-success' : 'btn-success' }}"
                                        name="status"
                                        value="verified"
                                        type="submit"
                                        data-quick-verify-btn>
                                        <span class="fas fa-check me-1" aria-hidden="true"></span>Verifikasi dokumen
                                    </button>
                                    <button class="btn btn-xs btn-outline-danger" type="button" data-toggle-reject-box>
                                        <span class="fas fa-times me-1" aria-hidden="true"></span>Tolak dokumen
                                    </button>
                                </div>

                                <div class="mt-2 pt-2 border-top {{ $showRejectBox ? '' : 'd-none' }}" data-reject-box>
                                    <div class="d-flex flex-wrap gap-1 mb-1">
                                        @foreach($presetReasons as $preset)
                                            <button type="button" class="btn btn-xs btn-falcon-default fs-11 py-0 px-2" data-reject-preset="{{ $preset }}">{{ $preset }}</button>
                                        @endforeach
                                    </div>
                                    <label class="form-label fs-11 fw-semi-bold d-block mb-1">
                                        Alasan penolakan (wajib jika ditolak)
                                        <textarea name="notes" class="form-control form-control-sm mt-1" rows="2" maxlength="2000" placeholder="Contoh: foto buram atau dokumen tidak sesuai.">{{ $noteText }}</textarea>
                                    </label>
                                    <div class="d-flex flex-wrap gap-1">
                                        <button class="btn btn-xs btn-danger" name="status" value="rejected" type="submit">Kirim Penolakan</button>
                                        <button class="btn btn-xs btn-falcon-default" type="button" data-cancel-reject-box>Batal</button>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-muted fs-10 mb-0">Belum ada persyaratan dokumen untuk bagian ini.</p>
    @endif
</div>
