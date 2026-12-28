@php
    $steps = [];

    // Step 1: Pengajuan ORMAWA
    $steps[] = [
        'num' => 1,
        'title' => $letter->organization->kode ?? 'ORMAWA',
        'subtitle' => 'Pengajuan',
        'state' => 'done',
        'badge' => 'Diajukan',
        'time' => optional($letter->diajukanPada ?? $letter->dibuatPada)->format('d/m/Y H:i'),
        'actor' => $letter->user?->nama,
        'icon' => 'ri-check-line',
    ];

    if ($letter->isDirectInvitation()) {
        $isRecipientViewer = auth()->check() && $letter->isIncomingInvitationFor(auth()->user());
        $steps[] = [
            'num' => 2,
            'title' => $letter->targetOrganization?->kode ?? $letter->targetUser?->nama ?? $letter->tujuan,
            'subtitle' => $isRecipientViewer ? 'Penerima' : 'Penerima Langsung',
            'state' => 'done',
            'badge' => $isRecipientViewer ? 'Diterima' : 'Terkirim Langsung',
            'time' => optional($letter->disetujuiPada ?? $letter->diajukanPada)->format('d/m/Y H:i'),
            'actor' => null,
            'icon' => $isRecipientViewer ? 'ri-mail-check-fill' : 'ri-send-plane-fill',
        ];
    } else {
        foreach ($letter->approvals as $ap) {
            $isActive = $letter->tahapSekarang === $ap->urutanTahap
                && ! in_array($letter->status, ['disetujui', 'ditolak', 'revisi'], true);

            $state = match (true) {
                $ap->status === 'disetujui' => 'done',
                $ap->status === 'revisi' => 'warning',
                $ap->status === 'ditolak' => 'danger',
                $isActive => 'active',
                default => 'pending',
            };

            $icon = match ($state) {
                'done' => 'ri-check-line',
                'active' => 'ri-time-line',
                'warning' => 'ri-edit-2-line',
                'danger' => 'ri-close-line',
                default => null,
            };

            $badge = match ($state) {
                'done' => 'Disetujui',
                'active' => 'Diproses',
                'warning' => 'Revisi',
                'danger' => 'Ditolak',
                default => 'Menunggu',
            };

            $shortTitle = match ($ap->peranPenyetuju) {
                'admin' => 'Staf Admin',
                'kaprodi' => 'Kaprodi' . ($ap->prodi ? ' ' . $ap->prodi->kode : ''),
                'pembina' => $ap->organization ? 'Pembina ' . $ap->organization->kode : 'Pembina Kemahasiswaan',
                'direktur' => 'Direktur PEI',
                default => $ap->roleLabel(),
            };

            $subtitle = match ($ap->peranPenyetuju) {
                'admin' => 'Verifikasi Awal',
                'kaprodi' => 'Program Studi',
                'pembina' => $ap->organization ? 'Pembina HMJ' : 'Kemahasiswaan',
                'direktur' => 'Persetujuan Akhir',
                default => 'Verifikasi',
            };

            $steps[] = [
                'num' => count($steps) + 1,
                'title' => $shortTitle,
                'subtitle' => $subtitle,
                'state' => $state,
                'badge' => $badge,
                'time' => $ap->diprosesPada ? $ap->diprosesPada->format('d/m/Y H:i') : null,
                'actor' => $ap->approver?->nama,
                'icon' => $icon,
            ];
        }
    }

    $totalSteps = count($steps);
    $doneSteps = collect($steps)->where('state', 'done')->count();
    $progressPct = $totalSteps > 1
        ? (int) round((max(0, $doneSteps - 1) / ($totalSteps - 1)) * 100)
        : 100;
    if ($letter->status === 'disetujui') {
        $progressPct = 100;
    }
@endphp

<style>
.approval-flow-wrap {
    padding: 0.25rem 0;
}
.approval-stepper {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    position: relative;
    gap: 0.5rem;
}
.approval-step {
    flex: 1 1 0;
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    min-width: 0;
    padding: 0 0.35rem;
}
/* Connecting line between circles */
.approval-step:not(:last-child)::after {
    content: '';
    position: absolute;
    top: 21px;
    left: calc(50% + 26px);
    width: calc(100% - 52px + 0.5rem);
    height: 3px;
    border-radius: 99px;
    background: #e7e7ec;
    z-index: 1;
}
.approval-step.is-done:not(:last-child)::after {
    background: linear-gradient(90deg, #56ca00 0%, #72d629 100%);
}
.approval-step.is-active:not(:last-child)::after {
    background: repeating-linear-gradient(90deg, #d7cdfc 0, #d7cdfc 6px, transparent 6px, transparent 11px);
}
.approval-step.is-warning:not(:last-child)::after {
    background: repeating-linear-gradient(90deg, #ffe0a3 0, #ffe0a3 6px, transparent 6px, transparent 11px);
}
.approval-step.is-danger:not(:last-child)::after {
    background: repeating-linear-gradient(90deg, #ffc4c6 0, #ffc4c6 6px, transparent 6px, transparent 11px);
}

.approval-node {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 2;
    font-weight: 700;
    font-size: 0.9rem;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    background: #fff;
    border: 2px solid #d9d8e1;
    color: #8a8d93;
}
.approval-step.is-done .approval-node {
    background: #56ca00;
    border-color: #56ca00;
    color: #fff;
    box-shadow: 0 4px 12px rgba(86, 202, 0, 0.28);
}
.approval-step.is-active .approval-node {
    background: #8c57ff;
    border-color: #8c57ff;
    color: #fff;
    box-shadow: 0 0 0 6px rgba(140, 87, 255, 0.16), 0 4px 12px rgba(140, 87, 255, 0.32);
    animation: stepPulse 2.2s infinite;
}
.approval-step.is-warning .approval-node {
    background: #ffb400;
    border-color: #ffb400;
    color: #fff;
    box-shadow: 0 0 0 6px rgba(255, 180, 0, 0.18);
}
.approval-step.is-danger .approval-node {
    background: #ff4c51;
    border-color: #ff4c51;
    color: #fff;
    box-shadow: 0 0 0 6px rgba(255, 76, 81, 0.16);
}
@keyframes stepPulse {
    0%, 100% { box-shadow: 0 0 0 5px rgba(140, 87, 255, 0.16), 0 4px 12px rgba(140, 87, 255, 0.3); }
    50% { box-shadow: 0 0 0 9px rgba(140, 87, 255, 0.08), 0 4px 14px rgba(140, 87, 255, 0.35); }
}

.approval-title {
    margin-top: 0.75rem;
    font-weight: 600;
    font-size: 0.875rem;
    line-height: 1.3;
    color: #2e263d;
}
.approval-step.is-pending .approval-title {
    color: #8a8d93;
    font-weight: 500;
}
.approval-step.is-active .approval-title {
    color: #8c57ff;
}
.approval-sub {
    font-size: 0.75rem;
    color: #8a8d93;
    margin-top: 0.1rem;
}
.approval-meta {
    margin-top: 0.45rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.25rem;
}
.approval-time {
    font-size: 0.72rem;
    color: #8a8d93;
}

/* Mobile vertical layout */
@media (max-width: 767.98px) {
    .approval-stepper {
        flex-direction: column;
        gap: 1.1rem;
    }
    .approval-step {
        flex-direction: row;
        align-items: flex-start;
        text-align: left;
        width: 100%;
        gap: 0.85rem;
        padding: 0;
    }
    .approval-step:not(:last-child)::after {
        top: 46px;
        left: 21px;
        width: 3px;
        height: calc(100% - 26px);
    }
    .approval-title {
        margin-top: 0.1rem;
    }
    .approval-meta {
        align-items: flex-start;
    }
}
</style>

<div class="approval-flow-wrap">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-5">
        <div class="d-flex align-items-center gap-2">
            <span class="fw-semibold text-heading">Alur Persetujuan</span>
            @if($letter->isDirectInvitation())
                @php $isRecipientViewerHeader = auth()->check() && $letter->isIncomingInvitationFor(auth()->user()); @endphp
                <span class="badge rounded-pill bg-label-success">{{ $isRecipientViewerHeader ? 'Surat Diterima' : 'Langsung Tanpa Berjenjang' }}</span>
            @else
                <span class="badge rounded-pill bg-label-primary">{{ $doneSteps }}/{{ $totalSteps }} Tahap</span>
            @endif
        </div>
        <div class="d-flex align-items-center gap-2" style="min-width: 160px;">
            <div class="progress w-100" style="height: 6px;">
                <div class="progress-bar {{ $letter->status === 'ditolak' ? 'bg-danger' : ($letter->status === 'revisi' ? 'bg-warning' : ($letter->status === 'disetujui' ? 'bg-success' : 'bg-primary')) }}"
                     role="progressbar"
                     style="width: {{ max(10, $progressPct) }}%"
                     aria-valuenow="{{ $progressPct }}" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <small class="fw-medium text-body-secondary">{{ $progressPct }}%</small>
        </div>
    </div>

    <div class="approval-stepper">
        @foreach($steps as $st)
            <div class="approval-step is-{{ $st['state'] }}">
                <div class="approval-node">
                    @if($st['icon'])
                        <i class="ri {{ $st['icon'] }} icon-20px"></i>
                    @else
                        <span>{{ str_pad((string) $st['num'], 2, '0', STR_PAD_LEFT) }}</span>
                    @endif
                </div>
                <div class="approval-content">
                    <div class="approval-title">{{ $st['title'] }}</div>
                    <div class="approval-sub">{{ $st['subtitle'] }}</div>
                    <div class="approval-meta">
                        @php
                            $pillClass = match ($st['state']) {
                                'done' => 'bg-label-success',
                                'active' => 'bg-label-primary',
                                'warning' => 'bg-label-warning',
                                'danger' => 'bg-label-danger',
                                default => 'bg-label-secondary',
                            };
                        @endphp
                        <span class="badge rounded-pill {{ $pillClass }}" style="font-size: 0.7rem;">{{ $st['badge'] }}</span>
                        @if($st['time'])
                            <span class="approval-time">{{ $st['time'] }}</span>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
