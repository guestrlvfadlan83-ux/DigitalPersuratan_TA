@extends('layouts/contentNavbarLayout')

@section('title', 'Ajukan Surat')

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h5 class="card-title m-0">Form Pengajuan Surat</h5>
        <a href="{{ route('facilities.index') }}" target="_blank" class="btn btn-sm btn-outline-primary">
            <i class="ri ri-building-2-line me-1"></i>Cek Ruangan
        </a>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('letters.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="row g-5">
                <div class="col-md-6">
                    <div class="form-floating form-floating-outline">
                        <select name="letter_category_id" id="letter_category_id" class="form-select" required onchange="syncCategoryFields()">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}"
                                    data-code="{{ strtoupper($cat->kode) }}"
                                    data-budget="{{ $cat->butuhDana ? '1' : '0' }}"
                                    data-proposal="{{ $cat->butuhProposal ? '1' : '0' }}"
                                    @selected(old('letter_category_id', $selectedCategoryId) == $cat->id)>
                                    [{{ $cat->kode }}] {{ $cat->nama }}
                                </option>
                            @endforeach
                        </select>
                        <label for="letter_category_id">Kategori Surat *</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating form-floating-outline">
                        @if(auth()->user()->peran === 'admin')
                            <select name="organization_id" id="organization_id" class="form-select" required>
                                <option value="">-- Pilih ORMAWA --</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" @selected(old('organization_id') == $org->id)>
                                        {{ $org->kode }} — {{ $org->nama }}
                                    </option>
                                @endforeach
                            </select>
                            <label for="organization_id">ORMAWA *</label>
                        @else
                            <input type="text" class="form-control" id="org_readonly" value="{{ auth()->user()->organization?->kode }} — {{ auth()->user()->organization?->nama }}" disabled>
                            <label for="org_readonly">ORMAWA</label>
                        @endif
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating form-floating-outline">
                        <input type="text" id="title" name="title" class="form-control" value="{{ old('title') }}" placeholder="Perihal surat" required>
                        <label for="title">Perihal / Judul Surat *</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating form-floating-outline">
                        <select id="recipient_key" name="recipient_key" class="form-select" required onchange="updateFlowHint()">
                            <option value="">-- Pilih Tujuan Surat --</option>
                        </select>
                        <label for="recipient_key">Tujuan Surat *</label>
                    </div>
                    <small id="recipientFlowHint" class="d-block mt-1 text-body-secondary"></small>
                </div>

                <div class="col-md-6">
                    <div class="form-floating form-floating-outline">
                        <input type="text" id="activity_name" name="activity_name" class="form-control" value="{{ old('activity_name') }}" placeholder="Nama kegiatan" required>
                        <label for="activity_name">Nama Kegiatan *</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating form-floating-outline">
                        <input type="text" id="activity_location" name="activity_location" class="form-control" value="{{ old('activity_location') }}" placeholder="Lokasi">
                        <label for="activity_location">Lokasi Kegiatan</label>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="form-floating form-floating-outline">
                        <input type="date" id="activity_date_start" name="activity_date_start" class="form-control" value="{{ old('activity_date_start', now()->addDays(3)->toDateString()) }}" required>
                        <label for="activity_date_start">Tanggal Mulai *</label>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="form-floating form-floating-outline">
                        <input type="date" id="activity_date_end" name="activity_date_end" class="form-control" value="{{ old('activity_date_end', now()->addDays(3)->toDateString()) }}">
                        <label for="activity_date_end">Tanggal Selesai</label>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="form-floating form-floating-outline">
                        <input type="time" id="activity_time_start" name="activity_time_start" class="form-control" value="{{ old('activity_time_start', '08:00') }}">
                        <label for="activity_time_start">Jam Mulai</label>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="form-floating form-floating-outline">
                        <input type="time" id="activity_time_end" name="activity_time_end" class="form-control" value="{{ old('activity_time_end', '16:00') }}">
                        <label for="activity_time_end">Jam Selesai</label>
                    </div>
                </div>

                <div class="col-md-6" id="budgetSection" style="display:none;">
                    <div class="form-floating form-floating-outline">
                        <input type="number" id="budget_amount" name="budget_amount" class="form-control" min="0" step="1000" value="{{ old('budget_amount') }}" placeholder="0">
                        <label for="budget_amount">Nominal Dana (Rp)</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-floating form-floating-outline">
                        <select name="room_id" id="room_id" class="form-select">
                            <option value="">-- Tidak Meminjam Ruangan --</option>
                            @foreach($rooms as $r)
                                <option value="{{ $r->id }}" @selected(old('room_id', $selectedFacilityId) == $r->id) @disabled($r->kondisi !== 'tersedia')>
                                    {{ $r->nama }} ({{ $r->lokasi }} · Kap. {{ $r->kapasitasJumlah }})
                                </option>
                            @endforeach
                        </select>
                        <label for="room_id">Pinjam Ruangan / Workshop</label>
                    </div>
                </div>

                @if($facilities->isNotEmpty())
                <div class="col-12">
                    <label class="form-label fw-semibold">Pinjam Fasilitas (Opsional)</label>
                    <div class="row g-3">
                        @foreach($facilities as $f)
                            <div class="col-md-6">
                                <div class="d-flex align-items-center justify-content-between border rounded p-3">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="facility_ids[]" value="{{ $f->id }}" id="fac_{{ $f->id }}"
                                            @checked(is_array(old('facility_ids')) && in_array($f->id, old('facility_ids')))
                                            @disabled($f->kondisi !== 'tersedia')>
                                        <label class="form-check-label" for="fac_{{ $f->id }}">
                                            <span class="fw-medium">{{ $f->nama }}</span>
                                            <small class="text-body-secondary d-block">Stok: {{ $f->kapasitasJumlah }} unit</small>
                                        </label>
                                    </div>
                                    <input type="number" name="facility_quantities[{{ $f->id }}]" value="{{ old('facility_quantities.' . $f->id, 1) }}" min="1" max="{{ $f->kapasitasJumlah }}" class="form-control form-control-sm" style="width: 72px;">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="col-12">
                    <div class="form-floating form-floating-outline">
                        <textarea id="content" name="content" class="form-control h-px-120" placeholder="Isi permohonan surat" required>{{ old('content') }}</textarea>
                        <label for="content">Isi / Uraian Surat *</label>
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="proposal_file" class="form-label">Proposal Kegiatan <span id="proposalBadge" class="badge bg-label-secondary ms-1">Opsional</span></label>
                    <input type="file" id="proposal_file" name="proposal_file" class="form-control" accept=".pdf,.doc,.docx">
                </div>

                <div class="col-md-6">
                    <label for="other_attachments" class="form-label">Lampiran Lainnya</label>
                    <input type="file" id="other_attachments" name="other_attachments[]" class="form-control" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                </div>
            </div>

            <div class="mt-6 d-flex justify-content-between">
                <a href="{{ route('letters.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="ri ri-send-plane-line me-1"></i>Kirim Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const RECIPIENT_GROUPS = @json($recipientGroups);
let savedRecipientKey = @json(old('recipient_key', 'pimpinan:direktur'));

function rebuildRecipientSelect(isUndangan) {
    const sel = document.getElementById('recipient_key');
    const prevValue = sel.value || savedRecipientKey;
    sel.innerHTML = '<option value="">-- Pilih Tujuan Surat --</option>';

    let valueStillValid = false;
    RECIPIENT_GROUPS.forEach(group => {
        if (group.sud_only && !isUndangan) return;
        if (!group.items || group.items.length === 0) return;

        const og = document.createElement('optgroup');
        og.label = group.label;
        group.items.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.key;
            opt.textContent = item.label;
            opt.dataset.flowSud = item.flow_sud || 'admin';
            if (item.key === prevValue) {
                opt.selected = true;
                valueStillValid = true;
            }
            og.appendChild(opt);
        });
        sel.appendChild(og);
    });

    if (!valueStillValid) {
        sel.value = isUndangan ? '' : 'pimpinan:direktur';
    }
    savedRecipientKey = sel.value;
    updateFlowHint();
}

function updateFlowHint() {
    const catSel = document.getElementById('letter_category_id');
    const catOpt = catSel.options[catSel.selectedIndex];
    const isUndangan = catOpt && catOpt.dataset.code === 'SUD';
    const recSel = document.getElementById('recipient_key');
    const recOpt = recSel.options[recSel.selectedIndex];
    const hint = document.getElementById('recipientFlowHint');

    if (!catOpt || !catOpt.value || !recOpt || !recOpt.value) {
        hint.textContent = '';
        hint.className = 'd-block mt-1 text-body-secondary';
        return;
    }

    if (isUndangan) {
        if (recOpt.dataset.flowSud === 'direct') {
            hint.innerHTML = '<i class="ri ri-send-plane-line me-1"></i>Langsung terkirim ke tujuan tanpa persetujuan berjenjang.';
            hint.className = 'd-block mt-1 text-success fw-medium';
        } else {
            hint.innerHTML = '<i class="ri ri-shield-check-line me-1"></i>Khusus undangan pimpinan: cukup persetujuan Staf Admin saja.';
            hint.className = 'd-block mt-1 text-info fw-medium';
        }
    } else {
        hint.innerHTML = '<i class="ri ri-flow-chart me-1"></i>Mengikuti alur verifikasi &amp; persetujuan berjenjang.';
        hint.className = 'd-block mt-1 text-body-secondary';
    }
}

function syncCategoryFields() {
    const sel = document.getElementById('letter_category_id');
    const opt = sel.options[sel.selectedIndex];
    const budgetSec = document.getElementById('budgetSection');
    const proposalBadge = document.getElementById('proposalBadge');

    if (!opt || !opt.value) {
        budgetSec.style.display = 'none';
        rebuildRecipientSelect(false);
        return;
    }

    budgetSec.style.display = opt.dataset.budget === '1' ? 'block' : 'none';
    const isUndangan = opt.dataset.code === 'SUD';
    rebuildRecipientSelect(isUndangan);

    if (opt.dataset.proposal === '1') {
        proposalBadge.textContent = 'Disarankan';
        proposalBadge.className = 'badge bg-label-warning ms-1';
    } else {
        proposalBadge.textContent = 'Opsional';
        proposalBadge.className = 'badge bg-label-secondary ms-1';
    }
}

document.addEventListener('DOMContentLoaded', syncCategoryFields);
</script>
@endpush
