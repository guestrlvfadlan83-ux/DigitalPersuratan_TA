@extends('layouts/contentNavbarLayout')

@section('title', 'Detail ' . $letter->kodeTracking)

@section('content')
<!-- Header & Stepper -->
<div class="card mb-6">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <span class="badge bg-label-secondary">{{ $letter->kodeTracking }}</span>
                <span class="badge {{ $letter->statusBadgeClass() }}">{{ $letter->statusLabel() }}</span>
                @if($letter->diarsipkan)
                    <span class="badge bg-label-info">Arsip</span>
                @endif
            </div>
            <h5 class="mb-0">{{ $letter->judul }}</h5>
            <small class="text-body-secondary">
                {{ $letter->category->nama }} · {{ $letter->organization->kode }}
                @if($letter->nomorSurat) · No. {{ $letter->nomorSurat }} @endif
            </small>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('letters.pdf', $letter) }}" target="_blank" class="btn btn-sm btn-outline-success">
                <i class="ri ri-file-pdf-2-line me-1"></i>PDF
            </a>
            @if($letter->status === 'revisi' && (auth()->user()->peran === 'admin' || auth()->user()->idOrmawa === $letter->idOrmawa))
                <a href="{{ route('letters.edit', $letter) }}" class="btn btn-sm btn-warning">Revisi</a>
            @endif
            @if(auth()->user()->peran === 'admin' || auth()->user()->idOrmawa === $letter->idOrmawa || $letter->isIncomingInvitationFor(auth()->user()) || auth()->user()->isApprover())
                <form method="POST" action="{{ route('archives.toggle', $letter) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm {{ $letter->diarsipkan ? 'btn-outline-secondary' : 'btn-outline-info' }}">
                        <i class="ri {{ $letter->diarsipkan ? 'ri-inbox-unarchive-line' : 'ri-archive-line' }} me-1"></i>{{ $letter->diarsipkan ? 'Lepas Arsip' : 'Arsipkan' }}
                    </button>
                </form>
            @endif
            <a href="{{ route('letters.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
        </div>
    </div>

    <div class="card-body border-top pt-5 pb-4">
        @include('_partials.approval-stepper', ['letter' => $letter])
    </div>
</div>

<!-- Approval Action Card -->
@if($canAct)
<div class="card border border-primary mb-6">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title m-0 text-primary">Tindakan: {{ $letter->currentApproval()->roleLabel() }}</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('letters.act', $letter) }}">
            @csrf
            <div class="form-floating form-floating-outline mb-4">
                <textarea id="notes" name="notes" class="form-control h-px-100" placeholder="Catatan disposisi">{{ old('notes') }}</textarea>
                <label for="notes">Catatan (wajib jika revisi / tolak)</label>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" name="decision" value="disetujui" class="btn btn-success">
                    <i class="ri ri-check-line me-1"></i>Setujui
                </button>
                <button type="submit" name="decision" value="revisi" class="btn btn-warning">
                    <i class="ri ri-restart-line me-1"></i>Revisi
                </button>
                <button type="submit" name="decision" value="ditolak" class="btn btn-danger" onclick="return confirm('Tolak pengajuan surat ini?')">
                    <i class="ri ri-close-line me-1"></i>Tolak
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<div class="row gy-6">
    <!-- Left Column -->
    <div class="col-lg-8">
        <div class="card mb-6">
            <h5 class="card-header">Detail Surat</h5>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-sm-6"><small class="text-body-secondary d-block">Nomor Surat</small><span class="fw-medium">{{ $letter->nomorSurat ?? '-' }}</span></div>
                    <div class="col-sm-6"><small class="text-body-secondary d-block">ORMAWA</small><span class="fw-medium">{{ $letter->organization->kode }} — {{ $letter->organization->nama }}</span></div>
                    <div class="col-sm-6"><small class="text-body-secondary d-block">Penanggung Jawab</small><span class="fw-medium">{{ $letter->user->nama }} ({{ $letter->user->nimNidn ?? '-' }})</span></div>
                    <div class="col-sm-6"><small class="text-body-secondary d-block">Tujuan</small><span class="fw-medium">{{ $letter->tujuan }}</span></div>
                    <div class="col-sm-6"><small class="text-body-secondary d-block">Kegiatan</small><span class="fw-medium">{{ $letter->namaKegiatan }}</span></div>
                    <div class="col-sm-6"><small class="text-body-secondary d-block">Lokasi</small><span class="fw-medium">{{ $letter->lokasiKegiatan ?? '-' }}</span></div>
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Tanggal</small>
                        <span class="fw-medium">
                            {{ optional($letter->tanggalMulai)->format('d M Y') ?? '-' }}
                            @if($letter->tanggalSelesai && $letter->tanggalSelesai->ne($letter->tanggalMulai))
                                – {{ $letter->tanggalSelesai->format('d M Y') }}
                            @endif
                        </span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Waktu</small>
                        <span class="fw-medium">
                            @if($letter->jamMulai)
                                {{ substr($letter->jamMulai, 0, 5) }} – {{ $letter->jamSelesai ? substr($letter->jamSelesai, 0, 5) : 'Selesai' }} WIB
                            @else - @endif
                        </span>
                    </div>
                    @if($letter->nominalDana)
                    <div class="col-sm-6">
                        <small class="text-body-secondary d-block">Nominal Dana</small>
                        <span class="fw-semibold text-primary">Rp {{ number_format((float)$letter->nominalDana, 0, ',', '.') }}</span>
                    </div>
                    @endif
                </div>

                <hr class="my-5">
                <small class="text-body-secondary d-block mb-2">Isi Surat</small>
                <div class="p-4 rounded bg-lighter" style="white-space: pre-line;">{{ $letter->isiSurat }}</div>
            </div>
        </div>

        @if($letter->bookings->isNotEmpty())
        <div class="card mb-6">
            <h5 class="card-header">Peminjaman Ruangan &amp; Fasilitas</h5>
            <div class="table-responsive text-nowrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Sarana</th>
                            <th>Jumlah</th>
                            <th>Jadwal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @foreach($letter->bookings as $b)
                            <tr>
                                <td><strong>{{ $b->facility->nama }}</strong><br><small class="text-body-secondary">{{ $b->facility->lokasi }}</small></td>
                                <td>{{ $b->jumlah }}</td>
                                <td>{{ $b->waktuMulai->format('d/m/Y H:i') }} – {{ $b->waktuSelesai->format('H:i') }}</td>
                                <td>
                                    <span class="badge {{ $b->statusPeminjaman === 'dipesan' ? 'bg-label-success' : ($b->statusPeminjaman === 'dibatalkan' ? 'bg-label-danger' : 'bg-label-warning') }}">
                                        {{ $b->statusLabel() }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <div class="card">
            <h5 class="card-header">Lampiran ({{ $letter->attachments->count() }})</h5>
            <div class="card-body">
                @forelse($letter->attachments as $att)
                    <div class="d-flex align-items-center justify-content-between border rounded p-3 mb-2">
                        <div>
                            <div class="fw-medium">{{ $att->namaFile }}</div>
                            <small class="text-body-secondary">{{ $att->fileTypeLabel() }} · {{ $att->formattedSize() }}</small>
                        </div>
                        <a href="{{ route('attachments.download', $att) }}" class="btn btn-sm btn-outline-primary">
                            <i class="ri ri-download-2-line me-1"></i>Unduh
                        </a>
                    </div>
                @empty
                    <span class="text-body-secondary small">Tidak ada lampiran.</span>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div class="col-lg-4">
        <div class="card mb-6">
            <h5 class="card-header">Tahap Persetujuan</h5>
            <div class="card-body">
                @if($letter->isDirectInvitation())
                    @php $isRec = $letter->isIncomingInvitationFor(auth()->user()); @endphp
                    <div class="d-flex align-items-center gap-3 p-3 rounded bg-label-success">
                        <span class="avatar avatar-sm rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center">
                            <i class="ri {{ $isRec ? 'ri-mail-check-fill' : 'ri-send-plane-fill' }}"></i>
                        </span>
                        <div class="small">
                            <div class="fw-semibold">{{ $isRec ? 'Diterima' : 'Terkirim Langsung' }}</div>
                            <div>{{ $isRec ? 'Dari ' . $letter->organization->kode : ($letter->targetOrganization?->kode ?? $letter->tujuan) }}</div>
                        </div>
                    </div>
                @else
                    <ul class="timeline mb-0 ps-2" style="list-style: none;">
                        @foreach($letter->approvals as $ap)
                            @php
                                $isCurrent = $letter->tahapSekarang === $ap->urutanTahap && !in_array($letter->status, ['disetujui', 'ditolak', 'revisi'], true);
                                $dotColor = match (true) {
                                    $ap->status === 'disetujui' => '#56ca00',
                                    $ap->status === 'revisi' => '#ffb400',
                                    $ap->status === 'ditolak' => '#ff4c51',
                                    $isCurrent => '#8c57ff',
                                    default => '#d4d3dc',
                                };
                                $badgeClass = match (true) {
                                    $ap->status === 'disetujui' => 'bg-label-success',
                                    $ap->status === 'revisi' => 'bg-label-warning',
                                    $ap->status === 'ditolak' => 'bg-label-danger',
                                    $isCurrent => 'bg-label-primary',
                                    default => 'bg-label-secondary',
                                };
                                $statusText = $isCurrent ? 'Diproses' : ucfirst($ap->status);
                            @endphp
                            <li class="position-relative ps-6 {{ !$loop->last ? 'pb-5' : '' }}" style="border-left: {{ !$loop->last ? '2px solid ' . ($ap->status === 'disetujui' ? '#b7eb8f' : '#ecebf1') : '2px solid transparent' }};">
                                <span class="position-absolute rounded-circle" style="width: 12px; height: 12px; left: -7px; top: 4px; background: {{ $dotColor }}; box-shadow: 0 0 0 4px {{ $isCurrent ? 'rgba(140,87,255,0.18)' : '#fff' }};"></span>
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="fw-semibold text-heading small">{{ $ap->urutanTahap }}. {{ $ap->roleLabel() }}</span>
                                    <span class="badge rounded-pill {{ $badgeClass }}" style="font-size: 0.7rem;">{{ $statusText }}</span>
                                </div>
                                @if($ap->approver)
                                    <small class="text-body-secondary d-block mt-1">
                                        {{ $ap->approver->nama }} · {{ optional($ap->diprosesPada)->format('d/m/Y H:i') }}
                                    </small>
                                @elseif($isCurrent)
                                    <small class="text-primary d-block mt-1">Menunggu tindakan verifikator</small>
                                @endif
                                @if($ap->catatan)
                                    <div class="small mt-2 px-3 py-2 rounded bg-lighter text-body fst-italic">"{{ $ap->catatan }}"</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <div class="card">
            <h5 class="card-header">Riwayat Log</h5>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    @foreach($letter->logs as $log)
                        <li class="list-group-item px-0">
                            <div class="fw-medium small">{{ $log->aksi }}</div>
                            <small class="text-body-secondary d-block">{{ $log->dibuatPada->format('d/m/Y H:i') }}</small>
                            <small>{{ $log->keterangan }}</small>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
