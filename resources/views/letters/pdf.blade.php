<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Resmi {{ $letter->kodeTracking }}</title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; color: #111; line-height: 1.5; margin: 22px 28px; }
        .kop { border-bottom: 3px double #0B2545; padding-bottom: 10px; margin-bottom: 18px; text-align: center; }
        .kop .inst { font-size: 14pt; font-weight: bold; color: #0B2545; letter-spacing: 0.5px; }
        .kop .org { font-size: 12.5pt; font-weight: bold; margin-top: 2px; text-transform: uppercase; }
        .kop .addr { font-size: 9.5pt; color: #333; margin-top: 4px; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 11.5pt; }
        .meta-table td { padding: 2px 4px; vertical-align: top; }
        .content { text-align: justify; margin: 14px 0; }
        .detail-table { width: 100%; border-collapse: collapse; margin: 12px 0 16px; font-size: 11pt; }
        .detail-table td { padding: 4px 6px; vertical-align: top; }
        .approval-box { margin-top: 24px; border: 1px solid #94A3B8; padding: 10px 12px; font-family: Arial, sans-serif; font-size: 9.5pt; }
        .approval-box h4 { margin: 0 0 8px; font-size: 10pt; color: #0B2545; text-transform: uppercase; }
        .approval-table { width: 100%; border-collapse: collapse; }
        .approval-table th, .approval-table td { border: 1px solid #CBD5E1; padding: 5px 7px; text-align: left; }
        .approval-table th { background: #F1F5F9; font-size: 9pt; }
        .status-stamp { display: inline-block; padding: 3px 10px; border: 1.5px solid #059669; color: #059669; font-weight: bold; font-family: Arial, sans-serif; font-size: 9.5pt; }
        .status-draft { border-color: #D97706; color: #D97706; }
        .footer-note { margin-top: 20px; font-family: Arial, sans-serif; font-size: 8.5pt; color: #475569; border-top: 1px solid #E2E8F0; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="kop">
        <div class="inst">POLITEKNIK ENJINERING INDORAMA</div>
        <div class="org">{{ $letter->organization->nama }} ({{ $letter->organization->kode }})</div>
        <div class="addr">Kembangkuning, Kec. Jatiluhur, Kabupaten Purwakarta, Jawa Barat 41152 • Website: pei.ac.id</div>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width:15%;">Nomor</td>
            <td style="width:2%;">:</td>
            <td style="width:53%;">{{ $letter->nomorSurat ?? '(Menunggu Persetujuan Akhir — ' . $letter->kodeTracking . ')' }}</td>
            <td style="width:30%;text-align:right;">Purwakarta, {{ optional($letter->disetujuiPada ?? $letter->diajukanPada ?? $letter->dibuatPada)->translatedFormat('d F Y') }}</td>
        </tr>
        <tr>
            <td>Kategori</td>
            <td>:</td>
            <td colspan="2">{{ $letter->category->nama }}</td>
        </tr>
        <tr>
            <td>Perihal</td>
            <td>:</td>
            <td colspan="2"><strong>{{ $letter->judul }}</strong></td>
        </tr>
        <tr>
            <td>Kode Tracking</td>
            <td>:</td>
            <td colspan="2">{{ $letter->kodeTracking }}</td>
        </tr>
    </table>

    <p style="margin-bottom:14px;">
        Kepada Yth.<br>
        <strong>{{ $letter->tujuan }}</strong><br>
        di Tempat
    </p>

    <p>Dengan hormat,</p>

    <div class="content">
        {!! nl2br(e($letter->isiSurat)) !!}
    </div>

    <p style="margin-bottom:4px;">Adapun rincian pelaksanaan kegiatan dimaksud adalah sebagai berikut:</p>
    <table class="detail-table">
        <tr>
            <td style="width:28%;">Nama Kegiatan</td>
            <td style="width:2%;">:</td>
            <td><strong>{{ $letter->namaKegiatan }}</strong></td>
        </tr>
        <tr>
            <td>Hari / Tanggal</td>
            <td>:</td>
            <td>
                {{ optional($letter->tanggalMulai)->translatedFormat('l, d F Y') ?? '-' }}
                @if($letter->tanggalSelesai && $letter->tanggalSelesai->ne($letter->tanggalMulai))
                    s/d {{ $letter->tanggalSelesai->translatedFormat('l, d F Y') }}
                @endif
            </td>
        </tr>
        @if($letter->jamMulai)
        <tr>
            <td>Waktu</td>
            <td>:</td>
            <td>{{ substr($letter->jamMulai, 0, 5) }} – {{ $letter->jamSelesai ? substr($letter->jamSelesai, 0, 5) : 'Selesai' }} WIB</td>
        </tr>
        @endif
        <tr>
            <td>Tempat / Lokasi</td>
            <td>:</td>
            <td>{{ $letter->lokasiKegiatan ?? '-' }}</td>
        </tr>
        @if($letter->nominalDana)
        <tr>
            <td>Nominal Dana Diajukan</td>
            <td>:</td>
            <td><strong>Rp {{ number_format((float)$letter->nominalDana, 0, ',', '.') }}</strong></td>
        </tr>
        @endif
        @if($letter->bookings->isNotEmpty())
        <tr>
            <td>Ruangan / Fasilitas</td>
            <td>:</td>
            <td>
                @foreach($letter->bookings as $b)
                    • {{ $b->facility->nama }} ({{ $b->jumlah }} {{ $b->facility->jenis === 'ruangan' ? 'ruang' : 'unit' }})<br>
                @endforeach
            </td>
        </tr>
        @endif
    </table>

    <p>Demikian surat permohonan ini kami sampaikan. Atas perhatian dan persetujuan Bapak/Ibu, kami ucapkan terima kasih.</p>

    <table style="width:100%;margin-top:26px;">
        <tr>
            <td style="width:55%;vertical-align:bottom;">
                <span class="status-stamp {{ $letter->status !== 'disetujui' ? 'status-draft' : '' }}">
                    STATUS: {{ strtoupper($letter->statusLabel()) }}
                </span>
            </td>
            <td style="width:45%;text-align:center;">
                Hormat kami,<br>
                <strong>{{ $letter->organization->kode }}</strong><br><br><br>
                <strong><u>{{ $letter->user->nama }}</u></strong><br>
                NIM: {{ $letter->user->nimNidn ?? '-' }}
            </td>
        </tr>
    </table>

    @if($letter->approvals->isNotEmpty())
    <div class="approval-box">
        <h4>Riwayat Verifikasi & Persetujuan Sistem (Disposisi Digital)</h4>
        <table class="approval-table">
            <thead>
                <tr>
                    <th style="width:6%;">No</th>
                    <th style="width:26%;">Tahap Persetujuan</th>
                    <th style="width:24%;">Pejabat / Verifikator</th>
                    <th style="width:14%;">Status</th>
                    <th style="width:30%;">Tanggal & Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($letter->approvals as $ap)
                    <tr>
                        <td>{{ $ap->urutanTahap }}</td>
                        <td>{{ $ap->roleLabel() }}</td>
                        <td>{{ $ap->approver?->nama ?? '-' }}</td>
                        <td><strong>{{ strtoupper($ap->status) }}</strong></td>
                        <td>
                            {{ optional($ap->diprosesPada)->format('d/m/Y H:i') ?? '-' }}
                            @if($ap->catatan)
                                <br><em>"{{ $ap->catatan }}"</em>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="approval-box">
        <h4>Keterangan Pengiriman Undangan</h4>
        <p style="margin:0;">Surat undangan {{ $letter->jenisTujuanUndangan === 'ormawa' ? 'antar ORMAWA' : 'personal' }} ini dikirim langsung oleh <strong>{{ $letter->organization->kode }}</strong> kepada <strong>{{ $letter->tujuan }}</strong> tanpa persetujuan berjenjang melalui SIMPERSURATAN PEI.</p>
    </div>
    @endif

    <div class="footer-note">
        Dokumen ini dihasilkan secara otomatis oleh Sistem Layanan Digital Persuratan ORMAWA Politeknik Enjinering Indorama (SIMPERSURATAN PEI).
        Kode Tracking: {{ $letter->kodeTracking }} • Dicetak pada: {{ now()->format('d/m/Y H:i') }} WIB.
    </div>
</body>
</html>
