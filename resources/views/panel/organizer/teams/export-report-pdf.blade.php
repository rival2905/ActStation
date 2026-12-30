<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Rekapitulasi Tim &amp; Foto Atlet — {{ $event->title }}</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 16px;
            font-size: 11px;
            background: #f8fafc;
        }
        .sheet {
            background: #fff;
            padding: 16px 20px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            margin-bottom: 16px;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            padding: 10px 14px;
            background: #0f172a;
            color: #fff;
            border-radius: 6px;
        }
        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }
        .status-pill {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            background: #1e293b;
            color: #cbd5e1;
            border: 1px solid #334155;
        }
        .status-pill.ready {
            background: #14532d;
            color: #bbf7d0;
            border-color: #166534;
        }
        .btn {
            display: inline-block;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 5px;
            border: 1px solid #2563eb;
            background: #2563eb;
            color: #fff;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-secondary {
            background: #334155;
            border-color: #475569;
            color: #fff;
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 12px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .meta { font-size: 10.5px; color: #475569; line-height: 1.45; }
        .kpi-row {
            display: flex;
            gap: 10px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        .kpi-box {
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 6px 12px;
            background: #f8fafc;
            min-width: 110px;
        }
        .kpi-box .label { font-size: 10px; color: #64748b; text-transform: uppercase; font-weight: 700; }
        .kpi-box .val { font-size: 16px; font-weight: 800; color: #0f172a; }
        h2.section-title {
            margin: 0 0 8px 0;
            font-size: 12.5px;
            text-transform: uppercase;
            color: #1e293b;
            border-left: 4px solid #2563eb;
            padding-left: 8px;
        }
        .team-header {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-bottom: none;
            padding: 8px 10px;
            border-radius: 4px 4px 0 0;
        }
        .team-header h3 {
            margin: 0 0 3px 0;
            font-size: 13px;
            color: #0f172a;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        th, td {
            border: 1px solid #94a3b8;
            padding: 5px 6px;
            text-align: left;
            vertical-align: middle;
        }
        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        th {
            background: #e2e8f0;
            font-weight: 700;
            font-size: 10px;
            text-transform: uppercase;
        }
        .text-center { text-align: center; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9.5px;
            font-weight: 700;
            white-space: nowrap;
        }
        .badge-wait { background: #fef9c3; color: #854d0e; border: 1px solid #fde047; }
        .photo-cell {
            width: 56px;
            padding: 4px;
            text-align: center;
        }
        .athlete-photo {
            width: 42px;
            height: 54px;
            object-fit: cover;
            object-position: top center;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            display: block;
            margin: 0 auto;
            background: #f8fafc;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .athlete-photo-empty {
            width: 42px;
            height: 54px;
            border-radius: 4px;
            border: 1px dashed #94a3b8;
            background: #f1f5f9;
            color: #64748b;
            font-size: 8px;
            font-weight: 600;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            padding: 2px;
            box-sizing: border-box;
            line-height: 1.2;
        }
        .team-block {
            margin-bottom: 16px;
        }
        body.split-per-team .team-block {
            break-before: page;
            page-break-before: always;
        }
        body.hide-summary #summarySheet {
            display: none !important;
        }
        body.hide-summary.split-per-team .team-block:first-of-type {
            break-before: auto;
            page-break-before: auto;
        }
        .footer {
            margin-top: 6px;
            font-size: 9.5px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }
        @media print {
            body { padding: 0; background: #fff; }
            .toolbar { display: none !important; }
            .sheet { border: none; padding: 0; margin: 0 0 10px 0; }
        }
    </style>
</head>
@php
    $isDraftRecap = ($activeTab ?? 'registered') === 'drafts';
@endphp
<body class="split-per-team">
    <div class="toolbar">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
            <strong>{{ $isDraftRecap ? 'Laporan Rekapitulasi Draft Tim & Foto Atlet' : 'Laporan Rekapitulasi Tim & Foto Atlet' }}</strong>
            <span style="opacity: .8;">({{ $teamDetails->count() }} {{ $isDraftRecap ? 'Draft' : 'Tim' }} &bull; {{ $totalAthletes }} Atlet)</span>
            <span id="photoLoadStatus" class="status-pill">Memeriksa foto...</span>
        </div>
        <div class="toolbar-actions">
            <label style="display: flex; align-items: center; gap: 5px; font-size: 12px; cursor: pointer;">
                <input type="checkbox" id="toggleSummary" checked onchange="document.body.classList.toggle('hide-summary', !this.checked)">
                Sertakan Ringkasan Semua Tim
            </label>
            <label style="display: flex; align-items: center; gap: 5px; font-size: 12px; cursor: pointer;">
                <input type="checkbox" id="togglePageBreak" checked onchange="document.body.classList.toggle('split-per-team', this.checked)">
                Pisah 1 Tim per Halaman
            </label>
            <button type="button" class="btn btn-secondary" onclick="window.close()">Tutup</button>
            <button type="button" class="btn" onclick="window.print()">Simpan PDF / Cetak</button>
        </div>
    </div>

    {{-- Halaman 1: Ringkasan Semua Tim --}}
    <div class="sheet" id="summarySheet">
        <div class="header">
            <div>
                <h1>{{ $isDraftRecap ? 'Laporan Rekapitulasi Draft Tim & Atlet' : 'Laporan Rekapitulasi Tim & Atlet' }}</h1>
                <div class="meta"><strong>Event:</strong> {{ $event->title }}</div>
            </div>
            <div class="meta" style="text-align: right;">
                <div><strong>Dicetak:</strong> {{ $generatedAt->format('d/m/Y H:i') }} WIB</div>
            </div>
        </div>

        <div class="kpi-row">
            <div class="kpi-box">
                <div class="label">Total Tim</div>
                <div class="val">{{ $teamDetails->count() }}</div>
            </div>
            <div class="kpi-box">
                <div class="label">Total Atlet</div>
                <div class="val">{{ $totalAthletes }}</div>
            </div>
            <div class="kpi-box">
                <div class="label">Total Ofisial</div>
                <div class="val">{{ $totalOfficials }}</div>
            </div>
        </div>

        <h2 class="section-title">Ringkasan Semua Tim</h2>
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 28px;">No</th>
                    <th>Nama Tim &amp; Sekolah/Komunitas</th>
                    <th>Kategori</th>
                    <th>PIC &amp; No. WA</th>
                    <th class="text-center" style="width: 56px;">Atlet</th>
                    <th style="width: 115px;">Status Tim</th>
                </tr>
            </thead>
            <tbody>
                @forelse($teamDetails as $team)
                    <tr>
                        <td class="text-center">{{ $team['no'] }}</td>
                        <td>
                            <strong>{{ $team['team_name'] }}</strong><br>
                            <span style="color:#475569;font-size:10px;">{{ $team['community'] }}</span>
                        </td>
                        <td>{{ $team['category'] }}</td>
                        <td>
                            {{ $team['contact_person'] }}<br>
                            <strong>{{ $team['contact_phone'] }}</strong>
                        </td>
                        <td class="text-center"><strong>{{ $team['athletes']->count() }}</strong></td>
                        <td>{{ $team['status'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center" style="padding: 16px; color: #64748b;">Tidak ada tim yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Halaman Berikutnya: Roster & Foto Atlet Per Tim --}}
    @foreach($teamDetails as $team)
        <div class="sheet team-block">
            <div class="team-header">
                <h3>#{{ $team['no'] }} &mdash; {{ $team['team_name'] }}</h3>
                <div class="meta">
                    <strong>Instansi/Komunitas:</strong> {{ $team['community'] }} &bull;
                    <strong>Kategori:</strong> {{ $team['category'] }} &bull;
                    <strong>Status:</strong> {{ $team['status'] }}
                </div>
                <div class="meta">
                    <strong>PIC:</strong> {{ $team['contact_person'] }} ({{ $team['contact_phone'] }}) &bull;
                    <strong>Pelatih/Ofisial:</strong> {{ $team['personnel_list'] }}
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 28px;">No</th>
                        <th class="text-center" style="width: 56px;">Foto</th>
                        <th>Nama Atlet</th>
                        <th class="text-center" style="width: 42px;">No.</th>
                        <th class="text-center" style="width: 56px;">Posisi</th>
                        <th class="text-center" style="width: 110px;">Tgl Lahir (Usia)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($team['athletes'] as $athlete)
                        <tr>
                            <td class="text-center">{{ $athlete['no'] }}</td>
                            <td class="photo-cell">
                                @if(! empty($athlete['photo_url']))
                                    <img
                                        src="{{ $athlete['photo_url'] }}"
                                        alt="Foto {{ $athlete['name'] }}"
                                        class="athlete-photo"
                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                    >
                                    <div class="athlete-photo-empty" style="display:none;">Tanpa Foto</div>
                                @else
                                    <div class="athlete-photo-empty">Tanpa Foto</div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $athlete['name'] }}</strong>
                                @if($athlete['is_captain'])
                                    <span class="badge badge-wait" style="margin-left: 4px;">Kapten</span>
                                @endif
                            </td>
                            <td class="text-center"><strong>{{ $athlete['jersey'] }}</strong></td>
                            <td class="text-center">{{ $athlete['position'] }}</td>
                            <td class="text-center">{{ $athlete['birth_date'] }} ({{ $athlete['age'] }} th)</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center" style="color: #64748b; padding: 14px;">Belum ada atlet di roster tim ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="footer">
                <span>{{ $event->title }} — Laporan Tim #{{ $team['no'] }} ({{ $team['team_name'] }})</span>
                <span>Dicetak: {{ $generatedAt->format('d/m/Y H:i') }} WIB</span>
            </div>
        </div>
    @endforeach

    <script>
        (function () {
            const statusEl = document.getElementById('photoLoadStatus');
            if (!statusEl) return;

            const images = Array.from(document.querySelectorAll('img.athlete-photo'));
            const total = images.length;

            if (total === 0) {
                statusEl.textContent = 'Foto siap cetak';
                statusEl.classList.add('ready');
                return;
            }

            let loaded = 0;

            function update() {
                if (loaded >= total) {
                    statusEl.textContent = `Foto siap cetak (${total}/${total})`;
                    statusEl.classList.add('ready');
                } else {
                    statusEl.textContent = `Memuat foto ${loaded}/${total}...`;
                }
            }

            images.forEach(function (img) {
                if (img.complete) {
                    loaded++;
                } else {
                    const done = function () {
                        loaded++;
                        update();
                    };
                    img.addEventListener('load', done, { once: true });
                    img.addEventListener('error', done, { once: true });
                }
            });

            update();
        })();
    </script>
</body>
</html>
