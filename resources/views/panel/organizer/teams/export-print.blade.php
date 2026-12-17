<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Registrasi Ulang — {{ $event->title }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 16px;
            font-size: 12px;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            padding: 10px 14px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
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
            background: #fff;
            color: #334155;
            border-color: #94a3b8;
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
            font-size: 17px;
            text-transform: uppercase;
        }
        .header .meta {
            font-size: 11px;
            color: #475569;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #94a3b8;
            padding: 6px 7px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background: #e2e8f0;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
        }
        .text-center { text-align: center; }
        .check-box {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 1.5px solid #334155;
            border-radius: 2px;
        }
        .sign-cell {
            min-width: 90px;
            height: 28px;
        }
        .footer {
            margin-top: 14px;
            font-size: 10px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
        }
        @media print {
            body { padding: 0; }
            .toolbar { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong>Mode Cetak Registrasi Ulang ({{ $activeTab === 'drafts' ? 'Draft Pendaftaran' : 'Tim Terdaftar' }})</strong>
            — Total: {{ $rows->count() }} baris
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn btn-secondary" onclick="window.close()">Tutup</button>
            <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="header">
        <div>
            <h1>{{ $activeTab === 'drafts' ? 'Daftar Follow-Up Draft Pendaftaran' : 'Daftar Hadir & Checklist Registrasi Ulang Tim' }}</h1>
            <div class="meta"><strong>Event:</strong> {{ $event->title }}</div>
        </div>
        <div class="meta" style="text-align: right;">
            <div><strong>Dicetak:</strong> {{ $generatedAt->format('d/m/Y H:i') }} WIB</div>
            <div><strong>Jumlah Data:</strong> {{ $rows->count() }} {{ $activeTab === 'drafts' ? 'draft' : 'tim' }}</div>
        </div>
    </div>

    @if($activeTab === 'drafts')
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 30px;">No</th>
                    <th>Nama Tim (Draft)</th>
                    <th>Kategori</th>
                    <th>Komunitas / Sekolah</th>
                    <th>Kontak PIC &amp; WA</th>
                    <th class="text-center" style="width: 55px;">Atlet</th>
                    <th style="width: 95px;">Status Draft</th>
                    <th style="width: 150px;">Catatan Follow-Up Panitia</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td>
                            <strong>{{ $row['team_name'] }}</strong><br>
                            <span style="color:#64748b;font-size:10px;">#{{ $row['draft_id'] }}</span>
                        </td>
                        <td>{{ $row['category'] }}</td>
                        <td>
                            {{ $row['community'] }}<br>
                            <span style="color:#64748b;font-size:10px;">{{ $row['account_email'] }}</span>
                        </td>
                        <td>
                            {{ $row['contact_person'] }}<br>
                            <strong>{{ $row['contact_phone'] }}</strong>
                        </td>
                        <td class="text-center">{{ $row['members_count'] }}</td>
                        <td>{{ $row['status'] }}</td>
                        <td class="sign-cell"></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 18px; color: #64748b;">Tidak ada draft yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 28px;">No</th>
                    <th>Nama Tim &amp; Komunitas</th>
                    <th>Kategori</th>
                    <th>Kontak PIC &amp; WA</th>
                    <th class="text-center" style="width: 55px;">Roster</th>
                    <th style="width: 90px;">Status</th>
                    <th class="text-center" style="width: 60px;">Hadir TM</th>
                    <th class="text-center" style="width: 75px;">Berkas Fisik</th>
                    <th class="text-center" style="width: 100px;">Paraf PIC</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td class="text-center">{{ $row['no'] }}</td>
                        <td>
                            <strong>{{ $row['team_name'] }}</strong><br>
                            <span style="color:#475569;font-size:10px;">{{ $row['community'] }}</span>
                        </td>
                        <td>{{ $row['category'] }}</td>
                        <td>
                            {{ $row['contact_person'] }}<br>
                            <strong>{{ $row['contact_phone'] }}</strong>
                        </td>
                        <td class="text-center">
                            <strong>{{ $row['members_count'] }}</strong> atlet<br>
                            <span style="color:#64748b;font-size:10px;">{{ $row['personnel_count'] }} ofisial</span>
                        </td>
                        <td>
                            {{ $row['status'] }}<br>
                            <span style="color:#64748b;font-size:10px;">{{ $row['payment_status'] }}</span>
                        </td>
                        <td class="text-center"><span class="check-box"></span></td>
                        <td class="text-center"><span class="check-box"></span></td>
                        <td class="sign-cell"></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 18px; color: #64748b;">Tidak ada tim terdaftar yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="footer">
        <span>Dokumen internal panitia — ActStation</span>
        <span>Catatan: Checklist Hadir TM &amp; Berkas Fisik diisi langsung oleh panitia saat registrasi ulang.</span>
    </div>
</body>
</html>
