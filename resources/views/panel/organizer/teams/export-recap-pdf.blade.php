<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekapitulasi Lengkap Tim &amp; Atlet — {{ $event->title }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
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
        .meta { font-size: 11px; color: #475569; }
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
            min-width: 120px;
        }
        .kpi-box .label { font-size: 10px; color: #64748b; text-transform: uppercase; font-weight: 700; }
        .kpi-box .val { font-size: 16px; font-weight: 800; color: #0f172a; }
        h2.section-title {
            margin: 0 0 8px 0;
            font-size: 13px;
            text-transform: uppercase;
            color: #1e293b;
            border-left: 4px solid #2563eb;
            padding-left: 8px;
        }
        .team-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-bottom: none;
            padding: 8px 10px;
            border-radius: 4px 4px 0 0;
        }
        .team-header h3 {
            margin: 0 0 2px 0;
            font-size: 13px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        th, td {
            border: 1px solid #94a3b8;
            padding: 5px 6px;
            text-align: left;
            vertical-align: middle;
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
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }
        .badge-ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .badge-wait { background: #fef9c3; color: #854d0e; border: 1px solid #fde047; }
        .badge-no { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .check-box {
            display: inline-block;
            width: 13px;
            height: 13px;
            border: 1.5px solid #334155;
            border-radius: 2px;
        }
        .team-block {
            break-inside: avoid;
            margin-bottom: 16px;
        }
        body.split-per-team .team-block {
            break-before: page;
            page-break-before: always;
        }
        .footer {
            margin-top: 8px;
            font-size: 10px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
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
        <div>
            <strong>Rekapitulasi PDF — {{ $isDraftRecap ? 'Draft Tim, Roster Atlet & Kelengkapan Dokumen' : 'Tim, Roster Atlet & Kelengkapan Dokumen' }}</strong>
            <span style="opacity: .8; margin-left: 8px;">({{ $teamDetails->count() }} {{ $isDraftRecap ? 'Draft' : 'Tim' }} &bull; {{ $totalAthletes }} Atlet)</span>
        </div>
        <div style="display: flex; align-items: center; gap: 12px;">
            <label style="display: flex; align-items: center; gap: 5px; font-size: 12px; cursor: pointer;">
                <input type="checkbox" id="togglePageBreak" checked onchange="document.body.classList.toggle('split-per-team', this.checked)">
                Pisah 1 Tim per Halaman
            </label>
            <button type="button" class="btn btn-secondary" onclick="window.close()">Tutup</button>
            <button type="button" class="btn" onclick="window.print()">Simpan PDF / Cetak</button>
        </div>
    </div>

    {{-- Halaman 1: Ringkasan Rekapitulasi Semua Tim --}}
    <div class="sheet">
        <div class="header">
            <div>
                <h1>{{ $isDraftRecap ? 'Rekapitulasi Lengkap Draft Pendaftaran & Roster Atlet' : 'Rekapitulasi Peserta & Registrasi Ulang Tim' }}</h1>
                <div class="meta"><strong>Event:</strong> {{ $event->title }}</div>
            </div>
            <div class="meta" style="text-align: right;">
                <div><strong>Dicetak:</strong> {{ $generatedAt->format('d/m/Y H:i') }} WIB</div>
                <div><strong>Keterangan:</strong> ✓ Terverifikasi &bull; • Menunggu &bull; ✗ Belum/Ditolak</div>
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

        <h2 class="section-title">1. Tabel Rekapitulasi Ringkasan Tim</h2>
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 28px;">No</th>
                    <th>Nama Tim &amp; Sekolah/Komunitas</th>
                    <th>Kategori</th>
                    <th>PIC &amp; No. WA</th>
                    <th class="text-center" style="width: 60px;">Atlet</th>
                    <th class="text-center" style="width: 85px;">Berkas Atlet</th>
                    <th style="width: 95px;">Status Tim</th>
                    <th class="text-center" style="width: 55px;">Hadir TM</th>
                    <th class="text-center" style="width: 85px;">Paraf PIC</th>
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
                        <td class="text-center">
                            @if($team['athletes']->count() > 0 && $team['complete_athletes_count'] === $team['athletes']->count())
                                <span class="badge badge-ok">{{ $team['complete_athletes_count'] }}/{{ $team['athletes']->count() }} Lengkap</span>
                            @else
                                <span class="badge badge-wait">{{ $team['complete_athletes_count'] }}/{{ $team['athletes']->count() }} Lengkap</span>
                            @endif
                        </td>
                        <td>{{ $team['status'] }}</td>
                        <td class="text-center"><span class="check-box"></span></td>
                        <td></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 16px; color: #64748b;">Tidak ada tim yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Halaman Berikutnya: Rekapitulasi Detail Per Tim & Roster Atlet --}}
    @foreach($teamDetails as $team)
        <div class="sheet team-block">
            <div class="team-header">
                <div>
                    <h3>#{{ $team['no'] }} &mdash; {{ $team['team_name'] }}</h3>
                    <div class="meta">
                        <strong>Instansi/Komunitas:</strong> {{ $team['community'] }} &bull;
                        <strong>Kategori:</strong> {{ $team['category'] }} &bull;
                        <strong>Status:</strong> {{ $team['status'] }}
                    </div>
                    <div class="meta" style="margin-top: 2px;">
                        <strong>PIC:</strong> {{ $team['contact_person'] }} ({{ $team['contact_phone'] }}) &bull;
                        <strong>Pelatih/Ofisial:</strong> {{ $team['personnel_list'] }}
                    </div>
                    @if($isDraftRecap && ! empty($team['missing_items']))
                        <div class="meta" style="margin-top: 4px; color: #991b1b;">
                            <strong>Perlu Dilengkapi:</strong> {{ implode(' • ', $team['missing_items']) }}
                        </div>
                    @endif
                </div>
                <div style="text-align: right;">
                    @foreach($team['team_docs'] as $td)
                        <div style="margin-bottom: 2px;">
                            <span style="font-size: 10px; color: #475569;">{{ $td['label'] }}:</span>
                            @if($td['status'] === 'verified')
                                <span class="badge badge-ok">✓ Terverifikasi</span>
                            @elseif($td['status'] === 'pending')
                                <span class="badge badge-wait">• Menunggu</span>
                            @else
                                <span class="badge badge-no">✗ Belum Ada</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 26px;">No</th>
                        <th>Nama Atlet</th>
                        <th class="text-center" style="width: 42px;">No.</th>
                        <th class="text-center" style="width: 48px;">Posisi</th>
                        <th class="text-center" style="width: 82px;">Tgl Lahir (Usia)</th>
                        @foreach($team['athlete_doc_cols'] as $docLabel)
                            <th class="text-center">{{ $docLabel }}</th>
                        @endforeach
                        <th class="text-center" style="width: 56px;">Cek Fisik</th>
                        <th class="text-center" style="width: 70px;">Paraf</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($team['athletes'] as $athlete)
                        <tr>
                            <td class="text-center">{{ $athlete['no'] }}</td>
                            <td>
                                <strong>{{ $athlete['name'] }}</strong>
                                @if($athlete['is_captain'])
                                    <span class="badge badge-wait" style="margin-left: 4px;">Kapten</span>
                                @endif
                            </td>
                            <td class="text-center"><strong>{{ $athlete['jersey'] }}</strong></td>
                            <td class="text-center">{{ $athlete['position'] }}</td>
                            <td class="text-center">{{ $athlete['birth_date'] }} ({{ $athlete['age'] }} th)</td>
                            @foreach($team['athlete_doc_cols'] as $code => $docLabel)
                                @php($st = $athlete['doc_states'][$code] ?? 'missing')
                                <td class="text-center">
                                    @if($st === 'verified')
                                        <span class="badge badge-ok">✓ Ada</span>
                                    @elseif($st === 'pending')
                                        <span class="badge badge-wait">• Menunggu</span>
                                    @elseif($st === 'rejected')
                                        <span class="badge badge-no">✗ Ditolak</span>
                                    @else
                                        <span class="badge badge-no">✗ Kosong</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-center"><span class="check-box"></span></td>
                            <td></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 7 + count($team['athlete_doc_cols']) }}" class="text-center" style="color: #64748b;">Belum ada atlet di roster tim ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="footer">
                <span>{{ $event->title }} — Rekapitulasi Tim #{{ $team['no'] }} ({{ $team['team_name'] }})</span>
                <span>Verifikator: _______________________ &nbsp;&nbsp; Perwakilan Tim: _______________________</span>
            </div>
        </div>
    @endforeach
</body>
</html>
