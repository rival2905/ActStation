<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lembar Prepare &amp; Absensi Pemain — {{ $event->title }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 16px;
            font-size: 11px;
            background: #f8fafc;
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
        .sheet {
            background: #fff;
            padding: 16px 18px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            margin-bottom: 18px;
            break-inside: avoid;
        }
        body.split-per-team .sheet:not(:first-of-type) {
            break-before: page;
            page-break-before: always;
        }
        .sheet-header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 10px;
        }
        .sheet-header h1 {
            margin: 0 0 2px 0;
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .meta { font-size: 10.5px; color: #475569; line-height: 1.45; }
        .team-box {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }
        .team-box h2 {
            margin: 0 0 3px 0;
            font-size: 14px;
            color: #0f172a;
        }
        .match-strip {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 8px;
            margin-bottom: 10px;
            font-size: 10.5px;
        }
        .match-field {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 5px 8px;
            background: #fff;
        }
        .match-field span { color: #64748b; font-weight: 600; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        th, td {
            border: 1px solid #64748b;
            padding: 6px 7px;
            text-align: left;
            vertical-align: middle;
        }
        th {
            background: #e2e8f0;
            font-weight: 700;
            font-size: 10px;
            text-transform: uppercase;
        }
        td { height: 24px; }
        .text-center { text-align: center; }
        .check-box {
            display: inline-block;
            width: 15px;
            height: 15px;
            border: 1.5px solid #0f172a;
            border-radius: 2px;
        }
        .jersey-box {
            display: inline-block;
            width: 44px;
            height: 20px;
            border: 1px dashed #64748b;
            border-radius: 3px;
            background: #fff;
        }
        .captain-tag {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: 700;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
            margin-left: 4px;
        }
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-top: 16px;
            font-size: 10.5px;
        }
        .sign-box {
            text-align: center;
        }
        .sign-line {
            margin-top: 38px;
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-weight: 600;
        }
        @media print {
            body { padding: 0; background: #fff; }
            .toolbar { display: none !important; }
            .sheet { border: none; padding: 0; margin: 0; }
        }
    </style>
</head>
<body class="split-per-team">
    <div class="toolbar">
        <div>
            <strong>Lembar Prepare &amp; Absensi Pemain (No. Punggung Kosong)</strong>
            <span style="opacity: .8; margin-left: 8px;">({{ $teamDetails->count() }} Tim &bull; {{ $totalAthletes }} Atlet)</span>
        </div>
        <div style="display: flex; align-items: center; gap: 12px;">
            <label style="display: flex; align-items: center; gap: 5px; font-size: 12px; cursor: pointer;">
                <input type="checkbox" id="togglePageBreak" checked onchange="document.body.classList.toggle('split-per-team', this.checked)">
                1 Tim per Halaman
            </label>
            <button type="button" class="btn btn-secondary" onclick="window.close()">Tutup</button>
            <button type="button" class="btn" onclick="window.print()">Simpan PDF / Cetak</button>
        </div>
    </div>

    @forelse($teamDetails as $team)
        <div class="sheet">
            <div class="sheet-header">
                <div>
                    <h1>Lembar Prepare &amp; Kehadiran Pemain</h1>
                    <div class="meta"><strong>{{ $event->title }}</strong></div>
                </div>
                <div class="meta" style="text-align: right;">
                    <div><strong>Kategori:</strong> {{ $team['category'] }}</div>
                    <div><strong>Dicetak:</strong> {{ $generatedAt->format('d/m/Y H:i') }} WIB</div>
                </div>
            </div>

            <div class="team-box">
                <div>
                    <h2>{{ $team['team_name'] }}</h2>
                    <div class="meta">
                        <strong>Instansi/Komunitas:</strong> {{ $team['community'] }}<br>
                        <strong>PIC:</strong> {{ $team['contact_person'] }} ({{ $team['contact_phone'] }}) &bull;
                        <strong>Pelatih/Ofisial:</strong> {{ $team['personnel_list'] }}
                    </div>
                </div>
                <div class="meta" style="text-align: right; white-space: nowrap;">
                    <div><strong>Tim #{{ $team['no'] }}</strong></div>
                    <div>Terdaftar: <strong>{{ $team['athletes']->count() }}</strong> atlet</div>
                </div>
            </div>

            <div class="match-strip">
                <div class="match-field"><span>Hari / Jam:</span> ___________________</div>
                <div class="match-field"><span>Lapangan / Game:</span> ______________</div>
                <div class="match-field"><span>Lawan:</span> _______________________</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 26px;">No</th>
                        <th>Nama Atlet</th>
                        <th class="text-center" style="width: 105px;">Tgl Lahir (Usia)</th>
                        <th class="text-center" style="width: 68px;">No. Punggung</th>
                        <th class="text-center" style="width: 52px;">Hadir</th>
                        <th class="text-center" style="width: 66px;">Cek Kartu</th>
                        <th style="width: 110px;">Paraf / Ket.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($team['athletes'] as $athlete)
                        <tr>
                            <td class="text-center">{{ $athlete['no'] }}</td>
                            <td>
                                <strong>{{ $athlete['name'] }}</strong>
                                @if($athlete['is_captain'])
                                    <span class="captain-tag">CAPTAIN</span>
                                @endif
                            </td>
                            <td class="text-center">{{ $athlete['birth_date'] }} ({{ $athlete['age'] }} th)</td>
                            <td class="text-center"><span class="jersey-box"></span></td>
                            <td class="text-center"><span class="check-box"></span></td>
                            <td class="text-center"><span class="check-box"></span></td>
                            <td></td>
                        </tr>
                    @endforeach
                    {{-- 2 baris cadangan bila ada tambahan di lapangan --}}
                    @for($extra = 1; $extra <= 2; $extra++)
                        <tr>
                            <td class="text-center" style="color: #94a3b8;">{{ $team['athletes']->count() + $extra }}</td>
                            <td></td>
                            <td></td>
                            <td class="text-center"><span class="jersey-box"></span></td>
                            <td class="text-center"><span class="check-box"></span></td>
                            <td class="text-center"><span class="check-box"></span></td>
                            <td></td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            <div class="meta">
                <strong>Catatan Meja Panitia:</strong> Isi <em>No. Punggung</em> sesuai jersey yang dikenakan pemain saat bertanding dan centang kolom <em>Hadir</em> setelah verifikasi fisik.
            </div>

            <div class="signatures">
                <div class="sign-box">
                    <div>Perwakilan Tim / Pelatih</div>
                    <div class="sign-line">( ______________________________ )</div>
                </div>
                <div class="sign-box">
                    <div>Panitia</div>
                    <div class="sign-line">( ______________________________ )</div>
                </div>
            </div>
        </div>
    @empty
        <div class="sheet" style="text-align: center; padding: 32px; color: #64748b;">
            Tidak ada data tim yang sesuai filter.
        </div>
    @endforelse
</body>
</html>
