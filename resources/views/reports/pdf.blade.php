<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Administrasi Persuratan ORMAWA PEI</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 9.5pt; color: #1E293B; margin: 16px; }
        .header { text-align: center; border-bottom: 2px solid #0B2545; padding-bottom: 8px; margin-bottom: 14px; }
        .header h2 { margin: 0; font-size: 13pt; color: #0B2545; }
        .header p { margin: 3px 0 0; font-size: 9pt; color: #475569; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .summary td { border: 1px solid #CBD5E1; padding: 6px 10px; background: #F8FAFC; text-align: center; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #CBD5E1; padding: 5px 7px; text-align: left; vertical-align: top; }
        table.data th { background: #0B2545; color: #FFF; font-size: 8.5pt; }
        .footer { margin-top: 16px; font-size: 8.5pt; color: #64748B; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h2>LAPORAN ADMINISTRASI PERSURATAN ORGANISASI MAHASISWA</h2>
        <p>POLITEKNIK ENJINERING INDORAMA (PEI) — PURWAKARTA</p>
        <p>Periode: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}</p>
    </div>

    <table class="summary">
        <tr>
            <td><strong>Total Pengajuan</strong><br>{{ $summary['total'] }}</td>
            <td><strong>Disetujui / Selesai</strong><br>{{ $summary['disetujui'] }}</td>
            <td><strong>Sedang Diproses</strong><br>{{ $summary['proses'] }}</td>
            <td><strong>Perlu Revisi</strong><br>{{ $summary['revisi'] }}</td>
            <td><strong>Ditolak</strong><br>{{ $summary['ditolak'] }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:4%;">No</th>
                <th style="width:12%;">Kode Tracking</th>
                <th style="width:17%;">Nomor Surat</th>
                <th style="width:9%;">Tanggal</th>
                <th style="width:10%;">ORMAWA</th>
                <th style="width:15%;">Kategori</th>
                <th style="width:21%;">Perihal / Kegiatan</th>
                <th style="width:12%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($letters as $i => $l)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $l->kodeTracking }}</td>
                    <td>{{ $l->nomorSurat ?? '-' }}</td>
                    <td>{{ optional($l->diajukanPada ?? $l->dibuatPada)->format('d/m/Y') }}</td>
                    <td>{{ $l->organization->kode }}</td>
                    <td>{{ $l->category->nama }}</td>
                    <td><strong>{{ $l->judul }}</strong><br>{{ $l->namaKegiatan }}</td>
                    <td>{{ $l->statusLabel() }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;">Tidak ada data surat pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak otomatis dari SIMPERSURATAN ORMAWA PEI pada {{ now()->format('d/m/Y H:i') }} WIB.
    </div>
</body>
</html>
