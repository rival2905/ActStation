@extends('layouts.app')

@section('title', 'Monitoring Balas Komentar - ActStation')

@section('content')
@php
    $badge = ['masuk' => 'secondary', 'di_office' => 'info', 'terjadwal' => 'primary', 'dieksekusi' => 'warning', 'terkirim' => 'success', 'gagal' => 'danger', 'tidak_pasti' => 'warning'];
    $icons = ['instagram' => 'fab fa-instagram', 'youtube' => 'fab fa-youtube', 'tiktok' => 'fab fa-tiktok'];
    $wib = fn ($at) => $at ? \Illuminate\Support\Carbon::parse($at, 'UTC')->timezone('Asia/Jakarta')->format('d M H:i') : null;
    $steps = fn ($row) => [
        ['Masuk ActStation', $row->received_at], ['Diambil Office', $row->office_received_at], ['Jadwal kirim', $row->scheduled_for],
        ['Dikirim n8n', $row->claimed_at], ['Hasil diterima', $row->result_at],
    ];
    $sort ??= 'received_at';
    $direction ??= 'desc';
@endphp

<div class="row gy-3 mb-3">
    <div class="col-12">
        <h4 class="mb-1 text-900 fw-bold">Monitoring Balas Komentar</h4>
        <p class="text-600 fs-10 mb-0">Perjalanan setiap komentar: masuk ke ActStation, diambil Office, dijadwalkan, dikirim n8n, sampai terbalas. Angka di bawah = posisi komentar saat ini. Hanya baca; tidak ada tombol kirim di sini.</p>
    </div>
</div>

<div class="row g-2 mb-3">
    @foreach($statuses as $key => $label)
    <div class="col-6 col-md">
        <a href="{{ route('admin.social-relay.index', array_filter(['status' => ($filters['status'] ?? null) === $key ? null : $key] + array_diff_key($filters, ['status' => 1, 'page' => 1]))) }}"
           class="card h-100 text-decoration-none relay-status-card {{ ($filters['status'] ?? null) === $key ? 'border border-primary' : '' }}"
           data-status-key="{{ $key }}"
           aria-current="{{ ($filters['status'] ?? null) === $key ? 'true' : 'false' }}">
            <div class="card-body py-2 px-3 d-flex flex-column justify-content-between">
                <div class="fs-11 text-600">{{ $label }}</div>
                <div class="fs-6 fw-bold text-{{ $badge[$key] }}">{{ $counts[$key] ?? 0 }}</div>
            </div>
        </a>
    </div>
    @endforeach
</div>

<div class="card mb-3" id="socialRelayTableContainer">
    <div class="card-header">
        <div class="row flex-between-center g-2">
            <div class="col-12 col-xl-auto d-flex flex-column justify-content-center pe-0">
                <h5 class="fs-9 mb-0 text-nowrap py-1">Daftar Komentar (<span id="relayCountHeader">{{ number_format($traces->total(), 0, ',', '.') }}</span>)</h5>
                <span class="fs-11 text-600">Isi komentar dan balasan tersimpan terenkripsi, jadi pencarian hanya memakai username dan ID.</span>
            </div>
            <div class="col-12 col-xl-auto ms-auto text-end ps-0">
                <div class="d-flex flex-wrap align-items-center justify-content-end gap-1 gap-sm-2">
                    <form class="d-inline-block" onsubmit="return false;">
                        <div class="input-group input-group-sm" style="width: 12.5rem;">
                            <input class="form-control shadow-none search border-end-0" type="search" id="relaySearchInput" maxlength="80" placeholder="@username atau ID..." title="Cari @username, ID komentar, ID postingan atau ID balasan" aria-label="Cari" value="{{ $filters['search'] ?? '' }}" autocomplete="off" />
                            <span class="input-group-text bg-white border-start-0 text-600"><span class="fa fa-search fs-10"></span></span>
                        </div>
                    </form>
                    <select class="form-select form-select-sm" id="relayStatusFilter" aria-label="Status" style="max-width: 10rem;">
                        <option value="">Semua Status</option>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['status'] ?? null) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select class="form-select form-select-sm" id="relayPlatformFilter" aria-label="Platform" style="max-width: 8.5rem;">
                        <option value="">Semua Platform</option>
                        @foreach($platforms as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['platform'] ?? null) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input id="relayFromFilter" type="date" lang="id" class="form-control form-control-sm" aria-label="Diterima dari" title="Diterima dari" value="{{ $filters['from'] ?? '' }}" style="max-width: 8.5rem;">
                    <input id="relayUntilFilter" type="date" lang="id" class="form-control form-control-sm" aria-label="Sampai" title="Sampai" value="{{ $filters['until'] ?? '' }}" style="max-width: 8.5rem;">
                    <button type="button" id="relayResetBtn" class="btn btn-sm btn-falcon-default" title="Reset filter">
                        <span class="fas fa-undo fs-11 me-1"></span>Reset
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body p-0 position-relative">
        <div id="relayLoadingOverlay" class="position-absolute top-0 start-0 w-100 h-100 d-none justify-content-center align-items-center bg-white bg-opacity-75 z-2" style="min-height: 200px;">
            <div class="spinner-border spinner-border-sm text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
        <div class="table-responsive scrollbar">
            <table class="table table-sm table-striped fs-10 mb-0 overflow-hidden" id="socialRelayTable">
                <caption class="visually-hidden">Daftar komentar dan status balasan</caption>
                <thead class="bg-200 text-900">
                    <tr>
                        <th scope="col" class="sort pe-1 align-middle white-space-nowrap ps-3" data-sort="platform" style="width: 22%; min-width: 170px; cursor: pointer;">
                            Sumber &rarr; Tujuan <span class="sort-icon-container"><span class="fas fa-sort fs-11 text-400 ms-1"></span></span>
                        </th>
                        <th scope="col" class="sort pe-1 align-middle white-space-nowrap" data-sort="commented_at" style="width: 28%; min-width: 200px; cursor: pointer;">
                            Komentar <span class="sort-icon-container"><span class="fas fa-sort fs-11 text-400 ms-1"></span></span>
                        </th>
                        <th scope="col" class="pe-1 align-middle white-space-nowrap" style="width: 28%; min-width: 200px;">
                            Balasan
                        </th>
                        <th scope="col" class="sort pe-3 align-middle white-space-nowrap" data-sort="received_at" style="width: 22%; min-width: 185px; cursor: pointer;">
                            Status &amp; Perjalanan <span class="sort-icon-container"><span class="fas fa-sort-down fs-11 text-primary ms-1"></span></span>
                        </th>
                    </tr>
                </thead>
                <tbody class="list" id="table-relay-body">
                    @forelse($traces as $row)
                    <tr class="btn-reveal-trigger">
                        <td class="align-middle ps-3">
                            <div class="fw-semi-bold text-900 text-nowrap">
                                <span class="{{ $icons[$row->platform] ?? 'fas fa-globe' }} me-1" aria-hidden="true"></span>{{ $platforms[$row->platform] ?? $row->platform }}
                            </div>
                            <div class="text-nowrap">{{ '@'.$row->account_ref }}</div>
                            <div class="text-600 fs-11">
                                dari {{ $row->username ? '@'.$row->username : 'tanpa nama' }}@if($row->permalink) &middot; <a href="{{ $row->permalink }}" target="_blank" rel="noopener noreferrer">postingan</a>@endif
                            </div>
                            @if($row->lane)
                                <div class="text-600 fs-11">ke: balasan publik{{ $row->lane === 'reply_dm' ? ' + DM' : '' }}</div>
                            @endif
                        </td>
                        <td class="align-middle">
                            <div class="text-900" style="white-space: normal; overflow-wrap: anywhere;">{{ \Illuminate\Support\Str::limit($row->comment_text ?? '—', 160) }}</div>
                            @if($row->platform === 'youtube')
                                <small class="text-body-secondary d-block">{{ $row->subscriber_verified ? 'Subscriber terverifikasi' : 'Status subscriber belum diketahui' }}</small>
                            @endif
                            <div class="text-600 fs-11">#{{ $row->comment_id }} &middot; {{ $wib($row->commented_at) ?? '—' }} WIB</div>
                        </td>
                        <td class="align-middle">
                            @if($row->reply_text)
                                <div class="text-900" style="white-space: normal; overflow-wrap: anywhere;">{{ \Illuminate\Support\Str::limit($row->reply_text, 160) }}</div>
                                @if($row->dm_text)
                                    <div class="text-600 fs-11 mt-1"><span class="fas fa-envelope me-1" aria-hidden="true"></span>DM: {{ \Illuminate\Support\Str::limit($row->dm_text, 120) }}</div>
                                @endif
                            @else
                                <span class="text-600 fst-italic">Menunggu Kenari / ACC founder</span>
                            @endif
                        </td>
                        <td class="align-middle pe-3">
                            <span class="badge rounded-pill badge-subtle-{{ $badge[$row->status] ?? 'secondary' }}">{{ $statuses[$row->status] ?? $row->status }}</span>
                            @if($row->status === 'terjadwal' && $row->scheduled_for)
                                <div class="fs-11 text-600 mt-1">dikirim sekitar {{ $wib($row->scheduled_for) }} WIB</div>
                            @endif
                            @if($row->reply_id)
                                <div class="fs-11 text-600 mt-1">ID balasan #{{ $row->reply_id }}</div>
                            @endif
                            @if($row->error_code)
                                <div class="fs-11 text-danger mt-1">{{ $row->error_code }}</div>
                            @endif
                            <details class="mt-1 fs-11">
                                <summary class="text-primary">Lihat perjalanan</summary>
                                <ol class="list-unstyled mb-0 mt-1">
                                    @foreach($steps($row) as [$label, $at])
                                        <li class="text-nowrap {{ $at ? 'text-900' : 'text-500' }}">
                                            <span class="fas {{ $at ? 'fa-check-circle text-success' : 'fa-circle text-300' }} me-1" aria-hidden="true"></span>{{ $label }}: {{ $at ? $wib($at).' WIB' : 'belum' }}
                                        </li>
                                    @endforeach
                                </ol>
                            </details>
                        </td>
                    </tr>
                    @empty
                    <tr class="empty-row">
                        <td colspan="4" class="text-center py-4 text-600">
                            <span class="fas fa-comments fs-6 d-block mb-2 text-400"></span>
                            <div class="fw-semi-bold">Belum ada komentar tercatat</div>
                            <div class="fs-11 text-500">Komentar muncul di sini setelah Collector n8n mengirimnya ke ActStation (tiap 1 jam).</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer d-flex align-items-center justify-content-between border-top py-2">
        <p class="mb-0 fs-10">
            <span class="d-none d-sm-inline-block" id="relayListInfo">
                Menampilkan {{ $traces->firstItem() ?? 0 }} sampai {{ $traces->lastItem() ?? 0 }} dari {{ number_format($traces->total(), 0, ',', '.') }} komentar
            </span>
        </p>
        <div class="d-flex align-items-center">
            <button class="btn btn-sm btn-falcon-default me-1" type="button" title="Previous" id="relayPaginationPrev" {{ $traces->onFirstPage() ? 'disabled' : '' }}>
                <span class="fas fa-chevron-left"></span>
            </button>
            <ul class="pagination mb-0" id="relayPaginationList"></ul>
            <button class="btn btn-sm btn-falcon-default ms-1" type="button" title="Next" id="relayPaginationNext" {{ !$traces->hasMorePages() ? 'disabled' : '' }}>
                <span class="fas fa-chevron-right"></span>
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('table-relay-body');
    const searchInput = document.getElementById('relaySearchInput');
    const statusFilter = document.getElementById('relayStatusFilter');
    const platformFilter = document.getElementById('relayPlatformFilter');
    const fromFilter = document.getElementById('relayFromFilter');
    const untilFilter = document.getElementById('relayUntilFilter');
    const resetBtn = document.getElementById('relayResetBtn');
    const infoEl = document.getElementById('relayListInfo');
    const countHeaderEl = document.getElementById('relayCountHeader');
    const prevBtn = document.getElementById('relayPaginationPrev');
    const nextBtn = document.getElementById('relayPaginationNext');
    const paginationList = document.getElementById('relayPaginationList');
    const loadingOverlay = document.getElementById('relayLoadingOverlay');
    const sortHeaders = document.querySelectorAll('#socialRelayTable thead th.sort');
    const statusCards = document.querySelectorAll('.relay-status-card');

    let state = {
        page: {{ $traces->currentPage() }},
        lastPage: {{ $traces->lastPage() }},
        perPage: {{ $traces->perPage() }},
        total: {{ $traces->total() }},
        search: searchInput ? searchInput.value.trim() : '',
        status: statusFilter ? statusFilter.value : '',
        platform: platformFilter ? platformFilter.value : '',
        from: fromFilter ? fromFilter.value : '',
        until: untilFilter ? untilFilter.value : '',
        sort: @json($sort),
        direction: @json($direction)
    };

    let abortCtrl = null;
    let debounceTimer = null;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        const d = document.createElement('div');
        d.textContent = String(str);
        return d.innerHTML;
    }

    function updateStatusCardsHighlight() {
        statusCards.forEach(function (card) {
            const key = card.getAttribute('data-status-key');
            const isActive = state.status === key;
            card.classList.toggle('border', isActive);
            card.classList.toggle('border-primary', isActive);
            card.setAttribute('aria-current', isActive ? 'true' : 'false');
        });
    }

    function renderPagination() {
        if (!paginationList) return;
        paginationList.innerHTML = '';

        const totalPages = state.lastPage;
        const current = state.page;
        if (totalPages <= 1) return;

        let startPage = Math.max(1, current - 2);
        let endPage = Math.min(totalPages, current + 2);

        if (current <= 3) {
            endPage = Math.min(totalPages, 5);
        }
        if (current >= totalPages - 2) {
            startPage = Math.max(1, totalPages - 4);
        }

        if (startPage > 1) {
            appendPageButton(1);
            if (startPage > 2) {
                appendEllipsis();
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            appendPageButton(i, i === current);
        }

        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                appendEllipsis();
            }
            appendPageButton(totalPages);
        }
    }

    function appendPageButton(pageNum, isActive = false) {
        const li = document.createElement('li');
        li.className = 'page-item' + (isActive ? ' active' : '');
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'page-link' + (isActive ? ' page' : '');
        btn.textContent = pageNum;
        btn.addEventListener('click', function () {
            if (state.page !== pageNum) {
                state.page = pageNum;
                fetchTraces();
            }
        });
        li.appendChild(btn);
        paginationList.appendChild(li);
    }

    function appendEllipsis() {
        const li = document.createElement('li');
        li.className = 'page-item disabled';
        li.innerHTML = '<span class="page-link">&hellip;</span>';
        paginationList.appendChild(li);
    }

    function updateHeaderSortIcons() {
        sortHeaders.forEach(function (th) {
            const col = th.getAttribute('data-sort');
            const container = th.querySelector('.sort-icon-container');
            if (!container) return;
            if (col === state.sort) {
                container.innerHTML = (state.direction === 'desc')
                    ? '<span class="fas fa-sort-down fs-11 text-primary ms-1"></span>'
                    : '<span class="fas fa-sort-up fs-11 text-primary ms-1"></span>';
            } else {
                container.innerHTML = '<span class="fas fa-sort fs-11 text-400 ms-1"></span>';
            }
        });
    }

    function renderRows(items) {
        if (!tbody) return;
        if (!items || items.length === 0) {
            tbody.innerHTML = `
                <tr class="empty-row">
                    <td colspan="4" class="text-center py-4 text-600">
                        <span class="fas fa-comments fs-6 d-block mb-2 text-400"></span>
                        <div class="fw-semi-bold">Belum ada komentar tercatat</div>
                        <div class="fs-11 text-500">Komentar muncul di sini setelah Collector n8n mengirimnya ke ActStation (tiap 1 jam).</div>
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = items.map(function (row) {
            const usernameText = row.username ? '@' + escapeHtml(row.username) : 'tanpa nama';
            const permalinkHtml = row.permalink
                ? ` &middot; <a href="${escapeHtml(row.permalink)}" target="_blank" rel="noopener noreferrer">postingan</a>`
                : '';
            const laneHtml = row.lane_label
                ? `<div class="text-600 fs-11">${escapeHtml(row.lane_label)}</div>`
                : '';
            const subscriberHtml = row.subscriber_label
                ? `<small class="text-body-secondary d-block">${escapeHtml(row.subscriber_label)}</small>`
                : '';
            const dmHtml = row.dm_text_limited
                ? `<div class="text-600 fs-11 mt-1"><span class="fas fa-envelope me-1" aria-hidden="true"></span>DM: ${escapeHtml(row.dm_text_limited)}</div>`
                : '';
            const replyHtml = row.reply_text_limited
                ? `<div class="text-900" style="white-space: normal; overflow-wrap: anywhere;">${escapeHtml(row.reply_text_limited)}</div>${dmHtml}`
                : '<span class="text-600 fst-italic">Menunggu Kenari / ACC founder</span>';
            const scheduledHtml = row.scheduled_for_wib
                ? `<div class="fs-11 text-600 mt-1">dikirim sekitar ${escapeHtml(row.scheduled_for_wib)} WIB</div>`
                : '';
            const replyIdHtml = row.reply_id
                ? `<div class="fs-11 text-600 mt-1">ID balasan #${escapeHtml(row.reply_id)}</div>`
                : '';
            const errorHtml = row.error_code
                ? `<div class="fs-11 text-danger mt-1">${escapeHtml(row.error_code)}</div>`
                : '';

            const stepsHtml = (row.steps || []).map(function (step) {
                const done = Boolean(step.at_wib);
                const textClass = done ? 'text-900' : 'text-500';
                const iconClass = done ? 'fa-check-circle text-success' : 'fa-circle text-300';
                const timeText = done ? `${escapeHtml(step.at_wib)} WIB` : 'belum';
                return `<li class="text-nowrap ${textClass}"><span class="fas ${iconClass} me-1" aria-hidden="true"></span>${escapeHtml(step.label)}: ${timeText}</li>`;
            }).join('');

            return `
                <tr class="btn-reveal-trigger">
                    <td class="align-middle ps-3">
                        <div class="fw-semi-bold text-900 text-nowrap">
                            <span class="${escapeHtml(row.platform_icon)} me-1" aria-hidden="true"></span>${escapeHtml(row.platform_label)}
                        </div>
                        <div class="text-nowrap">@${escapeHtml(row.account_ref)}</div>
                        <div class="text-600 fs-11">dari ${usernameText}${permalinkHtml}</div>
                        ${laneHtml}
                    </td>
                    <td class="align-middle">
                        <div class="text-900" style="white-space: normal; overflow-wrap: anywhere;">${escapeHtml(row.comment_text_limited)}</div>
                        ${subscriberHtml}
                        <div class="text-600 fs-11">#${escapeHtml(row.comment_id)} &middot; ${escapeHtml(row.commented_at_wib)} WIB</div>
                    </td>
                    <td class="align-middle">${replyHtml}</td>
                    <td class="align-middle pe-3">
                        <span class="badge rounded-pill badge-subtle-${escapeHtml(row.status_badge_type)}">${escapeHtml(row.status_label)}</span>
                        ${scheduledHtml}
                        ${replyIdHtml}
                        ${errorHtml}
                        <details class="mt-1 fs-11">
                            <summary class="text-primary">Lihat perjalanan</summary>
                            <ol class="list-unstyled mb-0 mt-1">${stepsHtml}</ol>
                        </details>
                    </td>
                </tr>
            `;
        }).join('');
    }

    function syncBrowserUrl() {
        const url = new URL(window.location.href);
        const fields = {
            search: state.search,
            status: state.status,
            platform: state.platform,
            from: state.from,
            until: state.until,
            sort: state.sort !== 'received_at' ? state.sort : '',
            direction: state.direction !== 'desc' ? state.direction : '',
            page: state.page > 1 ? String(state.page) : ''
        };
        Object.keys(fields).forEach(function (k) {
            if (fields[k]) url.searchParams.set(k, fields[k]);
            else url.searchParams.delete(k);
        });
        window.history.replaceState({}, '', url.toString());
    }

    function fetchTraces() {
        if (state.from && state.until && state.until < state.from) {
            return;
        }

        if (abortCtrl) {
            abortCtrl.abort();
        }
        abortCtrl = new AbortController();

        if (loadingOverlay) {
            loadingOverlay.classList.remove('d-none');
            loadingOverlay.classList.add('d-flex');
        }

        const params = new URLSearchParams();
        params.set('page', String(state.page));
        params.set('per_page', String(state.perPage));
        if (state.search) params.set('search', state.search);
        if (state.status) params.set('status', state.status);
        if (state.platform) params.set('platform', state.platform);
        if (state.from) params.set('from', state.from);
        if (state.until) params.set('until', state.until);
        params.set('sort', state.sort);
        params.set('direction', state.direction);

        fetch('{{ route('admin.social-relay.index') }}?' + params.toString(), {
            signal: abortCtrl.signal,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function (res) {
            if (!res.ok) throw new Error('Network error');
            return res.json();
        })
        .then(function (res) {
            state.total = res.total;
            state.lastPage = res.last_page;
            state.page = res.current_page;

            renderRows(res.data);

            const totalFormatted = new Intl.NumberFormat('id-ID').format(res.total);
            if (infoEl) {
                infoEl.textContent = `Menampilkan ${res.from || 0} sampai ${res.to || 0} dari ${totalFormatted} komentar`;
            }
            if (countHeaderEl) {
                countHeaderEl.textContent = totalFormatted;
            }

            if (prevBtn) {
                prevBtn.disabled = (state.page <= 1);
            }
            if (nextBtn) {
                nextBtn.disabled = (state.page >= state.lastPage);
            }

            renderPagination();
            updateHeaderSortIcons();
            updateStatusCardsHighlight();
            syncBrowserUrl();
        })
        .catch(function (err) {
            if (err.name !== 'AbortError') {
                console.error('Fetch social relay traces error:', err);
            }
        })
        .finally(function () {
            if (loadingOverlay) {
                loadingOverlay.classList.add('d-none');
                loadingOverlay.classList.remove('d-flex');
            }
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function (e) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                state.search = e.target.value.trim();
                state.page = 1;
                fetchTraces();
            }, 250);
        });
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', function (e) {
            state.status = e.target.value;
            state.page = 1;
            fetchTraces();
        });
    }

    if (platformFilter) {
        platformFilter.addEventListener('change', function (e) {
            state.platform = e.target.value;
            state.page = 1;
            fetchTraces();
        });
    }

    if (fromFilter) {
        fromFilter.addEventListener('change', function (e) {
            state.from = e.target.value;
            if (untilFilter) untilFilter.min = state.from;
            state.page = 1;
            fetchTraces();
        });
    }

    if (untilFilter) {
        untilFilter.addEventListener('change', function (e) {
            state.until = e.target.value;
            state.page = 1;
            fetchTraces();
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            state.search = '';
            state.status = '';
            state.platform = '';
            state.from = '';
            state.until = '';
            state.sort = 'received_at';
            state.direction = 'desc';
            state.page = 1;
            if (searchInput) searchInput.value = '';
            if (statusFilter) statusFilter.value = '';
            if (platformFilter) platformFilter.value = '';
            if (fromFilter) fromFilter.value = '';
            if (untilFilter) {
                untilFilter.value = '';
                untilFilter.min = '';
            }
            fetchTraces();
        });
    }

    statusCards.forEach(function (card) {
        card.addEventListener('click', function (e) {
            e.preventDefault();
            const key = card.getAttribute('data-status-key') || '';
            state.status = (state.status === key) ? '' : key;
            if (statusFilter) statusFilter.value = state.status;
            state.page = 1;
            fetchTraces();
        });
    });

    sortHeaders.forEach(function (th) {
        th.addEventListener('click', function () {
            const col = th.getAttribute('data-sort');
            if (!col) return;
            if (state.sort === col) {
                state.direction = (state.direction === 'asc') ? 'desc' : 'asc';
            } else {
                state.sort = col;
                state.direction = 'asc';
            }
            state.page = 1;
            fetchTraces();
        });
    });

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            if (state.page > 1) {
                state.page--;
                fetchTraces();
            }
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            if (state.page < state.lastPage) {
                state.page++;
                fetchTraces();
            }
        });
    }

    renderPagination();
    updateHeaderSortIcons();
});
</script>
@endpush
