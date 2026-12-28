@extends('layouts/contentNavbarLayout')

@section('title', 'Revisi ' . $letter->kodeTracking)

@section('content')
@php
    $revisionStep = $letter->approvals()->where('status', 'revisi')->latest('diprosesPada')->first();
@endphp

@if($revisionStep)
<div class="alert alert-warning mb-5">
    <strong>Catatan Revisi ({{ $revisionStep->roleLabel() }}):</strong> {{ $revisionStep->catatan ?: '-' }}
</div>
@endif

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <div>
            <h5 class="card-title m-0">Revisi Surat — {{ $letter->kodeTracking }}</h5>
            <small class="text-body-secondary">{{ $letter->category->nama }} · {{ $letter->organization->kode }}</small>
        </div>
        <a href="{{ route('letters.show', $letter) }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('letters.update', $letter) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="row g-5">
                <div class="col-md-6">
                    <div class="form-floating form-floating-outline">
                        <input type="text" id="title" name="title" class="form-control" value="{{ old('title', $letter->judul) }}" required>
                        <label for="title">Perihal *</label>
                    </div>
                </div>
                <div class="col-md-6">
                    @php
                        $isEditUndangan = strtoupper($letter->category->kode) === 'SUD';
                        $selectedRecipientKey = old('recipient_key', $currentRecipientKey);
                    @endphp
                    <div class="form-floating form-floating-outline">
                        <select id="recipient_key" name="recipient_key" class="form-select" required>
                            <option value="">-- Pilih Tujuan Surat --</option>
                            @foreach($recipientGroups as $group)
                                @if(!$group['sud_only'] || $isEditUndangan)
                                    @if(!empty($group['items']))
                                        <optgroup label="{{ $group['label'] }}">
                                            @foreach($group['items'] as $item)
                                                <option value="{{ $item['key'] }}" @selected($selectedRecipientKey === $item['key'])>
                                                    {{ $item['label'] }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                @endif
                            @endforeach
                        </select>
                        <label for="recipient_key">Tujuan Surat *</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-floating form-floating-outline">
                        <input type="text" id="activity_name" name="activity_name" class="form-control" value="{{ old('activity_name', $letter->namaKegiatan) }}" required>
                        <label for="activity_name">Nama Kegiatan *</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-floating form-floating-outline">
                        <input type="text" id="activity_location" name="activity_location" class="form-control" value="{{ old('activity_location', $letter->lokasiKegiatan) }}">
                        <label for="activity_location">Lokasi</label>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="form-floating form-floating-outline">
                        <input type="date" id="activity_date_start" name="activity_date_start" class="form-control" value="{{ old('activity_date_start', optional($letter->tanggalMulai)->toDateString()) }}" required>
                        <label for="activity_date_start">Tanggal Mulai *</label>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="form-floating form-floating-outline">
                        <input type="date" id="activity_date_end" name="activity_date_end" class="form-control" value="{{ old('activity_date_end', optional($letter->tanggalSelesai)->toDateString()) }}">
                        <label for="activity_date_end">Tanggal Selesai</label>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="form-floating form-floating-outline">
                        <input type="time" id="activity_time_start" name="activity_time_start" class="form-control" value="{{ old('activity_time_start', $letter->jamMulai ? substr($letter->jamMulai, 0, 5) : '') }}">
                        <label for="activity_time_start">Jam Mulai</label>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="form-floating form-floating-outline">
                        <input type="time" id="activity_time_end" name="activity_time_end" class="form-control" value="{{ old('activity_time_end', $letter->jamSelesai ? substr($letter->jamSelesai, 0, 5) : '') }}">
                        <label for="activity_time_end">Jam Selesai</label>
                    </div>
                </div>

                @if($letter->category->butuhDana || $letter->nominalDana)
                <div class="col-md-6">
                    <div class="form-floating form-floating-outline">
                        <input type="number" id="budget_amount" name="budget_amount" class="form-control" min="0" step="1000" value="{{ old('budget_amount', $letter->nominalDana) }}">
                        <label for="budget_amount">Nominal Dana (Rp)</label>
                    </div>
                </div>
                @endif

                <div class="col-12">
                    <div class="form-floating form-floating-outline">
                        <textarea id="content" name="content" class="form-control h-px-120" required>{{ old('content', $letter->isiSurat) }}</textarea>
                        <label for="content">Isi / Uraian Surat *</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="proposal_file" class="form-label">Unggah Revisi Proposal</label>
                    <input type="file" id="proposal_file" name="proposal_file" class="form-control" accept=".pdf,.doc,.docx">
                </div>
                <div class="col-md-6">
                    <label for="other_attachments" class="form-label">Lampiran Tambahan</label>
                    <input type="file" id="other_attachments" name="other_attachments[]" class="form-control" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                </div>
            </div>

            <div class="mt-6 d-flex justify-content-between">
                <a href="{{ route('letters.show', $letter) }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan &amp; Ajukan Ulang</button>
            </div>
        </form>
    </div>
</div>
@endsection
