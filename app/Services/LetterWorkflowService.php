<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Facility;
use App\Models\Letter;
use App\Models\LetterApproval;
use App\Models\LetterCategory;
use App\Models\LetterFacilityBooking;
use App\Models\LetterLog;
use App\Models\Organization;
use App\Models\User;
use Carbon\Carbon;

class LetterWorkflowService
{
    public function generateTrackingCode(?Organization $organization = null): string
    {
        $year = now()->format('Y');
        $rawCode = strtoupper(trim((string) ($organization?->kode ?? 'PEI')));
        $rawCode = preg_replace('/\s+PEI$/i', '', $rawCode);
        $orgPrefix = preg_replace('/[^A-Z0-9]/', '', $rawCode) ?: 'PEI';
        $prefix = "{$orgPrefix}-{$year}-";

        $last = Letter::where('kodeTracking', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('kodeTracking');

        $nextNumber = 1;
        if ($last) {
            $parts = explode('-', $last);
            $nextNumber = ((int) end($parts)) + 1;
        }

        do {
            $code = $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (Letter::where('kodeTracking', $code)->exists());

        return $code;
    }

    public function generateLetterNumber(Letter $letter): string
    {
        $year = now()->format('Y');
        $monthRoman = $this->romanMonth((int) now()->format('n'));
        $count = Letter::whereYear('disetujuiPada', $year)
            ->whereNotNull('nomorSurat')
            ->count() + 1;

        $seq = str_pad((string) $count, 3, '0', STR_PAD_LEFT);
        $catCode = strtoupper($letter->category->kode ?? 'SRT');
        $orgCode = strtoupper(str_replace(' ', '', $letter->organization->kode ?? 'ORMAWA'));

        return "{$seq}/{$catCode}/{$orgCode}/PEI/{$monthRoman}/{$year}";
    }

    /**
     * Daftar opsi dropdown Tujuan Surat (terstruktur berdasarkan kelompok).
     */
    public function recipientGroups(User $user): array
    {
        $pimpinanItems = [
            ['key' => 'pimpinan:direktur', 'label' => 'Direktur Politeknik Enjinering Indorama', 'flow_sud' => 'admin'],
            ['key' => 'pimpinan:wadir1', 'label' => 'Wakil Direktur I (Wadir 1) Politeknik Enjinering Indorama', 'flow_sud' => 'admin'],
            ['key' => 'pimpinan:wadir2', 'label' => 'Wakil Direktur II (Wadir 2) Politeknik Enjinering Indorama', 'flow_sud' => 'admin'],
            ['key' => 'pimpinan:admin', 'label' => 'Staf Administrasi & Kemahasiswaan PEI', 'flow_sud' => 'admin'],
        ];

        $pembinaKaprodiUsers = User::whereIn('peran', ['pembina', 'kaprodi'])
            ->where('aktif', true)
            ->orderByRaw("CASE peran WHEN 'pembina' THEN 1 ELSE 2 END")
            ->orderBy('nama')
            ->get();

        $pembinaKaprodiItems = [];
        foreach ($pembinaKaprodiUsers as $u) {
            $pembinaKaprodiItems[] = [
                'key' => "user:{$u->id}",
                'label' => $u->nama,
                'flow_sud' => 'direct',
            ];
        }

        $ormawaQuery = Organization::where('aktif', true)->orderBy('nama');
        if ($user->peran === 'ormawa' && $user->idOrmawa) {
            $ormawaQuery->where('id', '!=', $user->idOrmawa);
        }

        $ormawaItems = [];
        foreach ($ormawaQuery->get() as $org) {
            $ormawaItems[] = [
                'key' => "ormawa:{$org->id}",
                'label' => "Ketua {$org->nama} ({$org->kode})",
                'flow_sud' => 'direct',
            ];
        }

        return [
            [
                'id' => 'pimpinan',
                'label' => 'Pimpinan & Struktural Kampus PEI',
                'sud_only' => false,
                'items' => $pimpinanItems,
            ],
            [
                'id' => 'pembina_kaprodi',
                'label' => 'Pembina Kemahasiswaan, Pembina HMJ & Kaprodi (Langsung saat Undangan)',
                'sud_only' => false,
                'items' => $pembinaKaprodiItems,
            ],
            [
                'id' => 'ormawa',
                'label' => 'Antar ORMAWA PEI (Langsung Tanpa Approval)',
                'sud_only' => true,
                'items' => $ormawaItems,
            ],
        ];
    }

    /**
     * Memetakan nilai dropdown Tujuan Surat ke field tabel `surat`.
     */
    public function resolveRecipient(string $recipientKey, LetterCategory $category, Organization $senderOrg): array
    {
        $isUndangan = strtoupper($category->kode) === 'SUD';

        $pimpinanMap = [
            'pimpinan:direktur' => 'Direktur Politeknik Enjinering Indorama',
            'pimpinan:wadir1' => 'Wakil Direktur I (Wadir 1) Politeknik Enjinering Indorama',
            'pimpinan:wadir2' => 'Wakil Direktur II (Wadir 2) Politeknik Enjinering Indorama',
            'pimpinan:admin' => 'Staf Administrasi & Kemahasiswaan PEI',
        ];

        if (isset($pimpinanMap[$recipientKey])) {
            $targetUserId = null;
            if ($isUndangan && $recipientKey === 'pimpinan:direktur') {
                $targetUserId = User::where('peran', 'direktur')->where('aktif', true)->value('id');
            }

            return [
                'tujuan' => $pimpinanMap[$recipientKey],
                'jenisTujuanUndangan' => $isUndangan ? 'pimpinan' : null,
                'idOrmawaTujuan' => null,
                'idPenggunaTujuan' => $targetUserId,
            ];
        }

        if (str_starts_with($recipientKey, 'user:')) {
            $userId = (int) substr($recipientKey, 5);
            $targetUser = User::where('id', $userId)->where('aktif', true)->first();
            if (! $targetUser) {
                return ['error' => 'Tujuan surat (Pembina / Kaprodi) tidak valid.'];
            }

            return [
                'tujuan' => $targetUser->nama,
                'jenisTujuanUndangan' => $isUndangan ? 'personal' : null,
                'idOrmawaTujuan' => null,
                'idPenggunaTujuan' => $isUndangan ? $targetUser->id : null,
            ];
        }

        if (str_starts_with($recipientKey, 'ormawa:')) {
            if (! $isUndangan) {
                return ['error' => 'Tujuan Antar ORMAWA hanya tersedia untuk kategori Surat Undangan (SUD).'];
            }

            $orgId = (int) substr($recipientKey, 7);
            $targetOrg = Organization::where('id', $orgId)->where('aktif', true)->first();
            if (! $targetOrg) {
                return ['error' => 'ORMAWA tujuan tidak ditemukan.'];
            }

            if ($targetOrg->id === $senderOrg->id) {
                return ['error' => 'ORMAWA tujuan tidak boleh sama dengan ORMAWA pengirim.'];
            }

            return [
                'tujuan' => "Ketua {$targetOrg->nama} ({$targetOrg->kode})",
                'jenisTujuanUndangan' => 'ormawa',
                'idOrmawaTujuan' => $targetOrg->id,
                'idPenggunaTujuan' => null,
            ];
        }

        return ['error' => 'Pilihan tujuan surat tidak valid. Silakan pilih dari daftar yang tersedia.'];
    }

    /**
     * Menebak key dropdown dari data surat yang sudah tersimpan (untuk halaman edit/revisi).
     */
    public function guessRecipientKey(Letter $letter): string
    {
        if ($letter->idOrmawaTujuan) {
            return "ormawa:{$letter->idOrmawaTujuan}";
        }

        if ($letter->idPenggunaTujuan) {
            $u = User::find($letter->idPenggunaTujuan);
            if ($u && $u->peran === 'direktur') {
                return 'pimpinan:direktur';
            }
            if ($u) {
                return "user:{$u->id}";
            }
        }

        $exactMap = [
            'Direktur Politeknik Enjinering Indorama' => 'pimpinan:direktur',
            'Wakil Direktur I (Wadir 1) Politeknik Enjinering Indorama' => 'pimpinan:wadir1',
            'Wakil Direktur II (Wadir 2) Politeknik Enjinering Indorama' => 'pimpinan:wadir2',
            'Staf Administrasi & Kemahasiswaan PEI' => 'pimpinan:admin',
        ];

        if (isset($exactMap[$letter->tujuan])) {
            return $exactMap[$letter->tujuan];
        }

        $matchedUser = User::whereIn('peran', ['pembina', 'kaprodi'])
            ->where('nama', $letter->tujuan)
            ->first();
        if ($matchedUser) {
            return "user:{$matchedUser->id}";
        }

        return 'pimpinan:direktur';
    }

    public function initializeApprovalChain(Letter $letter, LetterCategory $category, Organization $organization): void
    {
        $letter->approvals()->delete();

        // Khusus Surat Undangan antar ORMAWA atau Personal (tanpa birokrasi): langsung terkirim tanpa approval berjenjang
        if (strtoupper($category->kode) === 'SUD' && $letter->isDirectInvitation()) {
            $letterNumber = $letter->nomorSurat ?: $this->generateLetterNumber($letter);
            $letter->update([
                'status' => 'disetujui',
                'nomorSurat' => $letterNumber,
                'tahapSekarang' => 0,
                'diajukanPada' => $letter->diajukanPada ?? now(),
                'disetujuiPada' => now(),
                'diarsipkan' => true,
                'diarsipkanPada' => now(),
            ]);

            $targetOrg = $letter->targetOrganization;
            $targetName = $targetOrg ? "{$targetOrg->kode} ({$targetOrg->nama})" : $letter->tujuan;
            $modeText = $letter->jenisTujuanUndangan === 'ormawa' ? 'antar ORMAWA' : 'personal';

            $this->log(
                $letter,
                $letter->user,
                'Undangan Langsung Terkirim',
                "Surat undangan {$modeText} dari {$organization->kode} langsung terkirim ke {$targetName} tanpa persetujuan berjenjang (No. Surat: {$letterNumber})."
            );

            // Kirim notifikasi langsung ke akun ORMAWA tujuan
            if ($letter->jenisTujuanUndangan === 'ormawa' && $letter->idOrmawaTujuan) {
                $recipients = User::where('idOrmawa', $letter->idOrmawaTujuan)
                    ->where('aktif', true)
                    ->get();

                foreach ($recipients as $recipient) {
                    $this->notifyUser(
                        $recipient->id,
                        $letter->id,
                        "Surat Undangan Masuk dari {$organization->kode}",
                        "{$organization->kode} mengundang {$targetOrg?->kode} pada kegiatan \"{$letter->namaKegiatan}\" ({$letter->judul}).",
                        'success'
                    );
                }
            }

            // Kirim notifikasi langsung ke akun personal bersangkutan (Kaprodi / Pembina)
            if ($letter->jenisTujuanUndangan === 'personal' && $letter->idPenggunaTujuan) {
                $this->notifyUser(
                    $letter->idPenggunaTujuan,
                    $letter->id,
                    "Surat Undangan Masuk dari {$organization->kode}",
                    "{$organization->kode} mengirimkan surat undangan langsung untuk kegiatan \"{$letter->namaKegiatan}\" ({$letter->judul}).",
                    'success'
                );
            }

            return;
        }

        $steps = [];
        $order = 1;

        // Tahap 1: Staf Admin (Verifikasi / Persetujuan Awal)
        $steps[] = [
            'urutanTahap' => $order++,
            'peranPenyetuju' => 'admin',
            'idProdiPenyetuju' => null,
            'idOrmawaPenyetuju' => null,
        ];

        // Khusus Surat Undangan ke Pimpinan (Direktur, Wadir 1, Wadir 2, dll): hanya butuh persetujuan Staf Admin saja
        $isPimpinanInvitation = strtoupper($category->kode) === 'SUD' && $letter->jenisTujuanUndangan === 'pimpinan';

        if (! $isPimpinanInvitation) {
            // Tahap Pembina HMJ (khusus HMJ yang memiliki akun Pembina HMJ aktif)
            if ($category->butuhPembina && $organization->jenis === 'HMJ') {
                $hasPembinaHmj = User::where('peran', 'pembina')
                    ->where('idOrmawa', $organization->id)
                    ->where('aktif', true)
                    ->exists();

                if ($hasPembinaHmj) {
                    $steps[] = [
                        'urutanTahap' => $order++,
                        'peranPenyetuju' => 'pembina',
                        'idProdiPenyetuju' => $organization->idProdi,
                        'idOrmawaPenyetuju' => $organization->id,
                    ];
                }
            }

            // Tahap Kaprodi (khusus HMJ yang berelasi dengan Prodi)
            if ($category->butuhKaprodi && $organization->jenis === 'HMJ' && $organization->idProdi) {
                $steps[] = [
                    'urutanTahap' => $order++,
                    'peranPenyetuju' => 'kaprodi',
                    'idProdiPenyetuju' => $organization->idProdi,
                    'idOrmawaPenyetuju' => null,
                ];
            }

            // Tahap Pembina Kemahasiswaan (tingkat kampus)
            if ($category->butuhPembina) {
                $steps[] = [
                    'urutanTahap' => $order++,
                    'peranPenyetuju' => 'pembina',
                    'idProdiPenyetuju' => null,
                    'idOrmawaPenyetuju' => null,
                ];
            }

            // Tahap Direktur (Persetujuan Akhir)
            if ($category->butuhDirektur) {
                $steps[] = [
                    'urutanTahap' => $order++,
                    'peranPenyetuju' => 'direktur',
                    'idProdiPenyetuju' => null,
                    'idOrmawaPenyetuju' => null,
                ];
            }
        }

        foreach ($steps as $step) {
            LetterApproval::create([
                'idSurat' => $letter->id,
                'urutanTahap' => $step['urutanTahap'],
                'peranPenyetuju' => $step['peranPenyetuju'],
                'idProdiPenyetuju' => $step['idProdiPenyetuju'],
                'idOrmawaPenyetuju' => $step['idOrmawaPenyetuju'],
                'status' => 'menunggu',
            ]);
        }

        $letter->update([
            'status' => 'diajukan',
            'tahapSekarang' => 1,
            'diajukanPada' => $letter->diajukanPada ?? now(),
        ]);

        $this->notifyApproversForStep($letter, $letter->approvals()->where('urutanTahap', 1)->first());
    }

    public function handleApprovalAction(Letter $letter, User $actor, string $decision, ?string $notes = null): void
    {
        $currentApproval = $letter->currentApproval();
        if (! $currentApproval) {
            return;
        }

        $roleLabel = $currentApproval->roleLabel();

        if ($decision === 'disetujui') {
            $currentApproval->update([
                'idPenyetuju' => $actor->id,
                'status' => 'disetujui',
                'catatan' => $notes,
                'diprosesPada' => now(),
            ]);

            $nextApproval = $letter->approvals()
                ->where('urutanTahap', '>', $currentApproval->urutanTahap)
                ->orderBy('urutanTahap')
                ->first();

            if ($nextApproval) {
                $nextStatus = match ($nextApproval->peranPenyetuju) {
                    'admin' => 'verifikasiadmin',
                    'kaprodi' => 'menunggukaprodi',
                    'pembina' => 'menunggupembina',
                    'direktur' => 'menunggudirektur',
                    default => 'diajukan',
                };

                $letter->update([
                    'status' => $nextStatus,
                    'tahapSekarang' => $nextApproval->urutanTahap,
                ]);

                $this->log(
                    $letter,
                    $actor,
                    "Disetujui oleh {$roleLabel}",
                    "Surat diteruskan ke tahap berikutnya: {$nextApproval->roleLabel()}." . ($notes ? " Catatan: {$notes}" : '')
                );

                $this->notifyUser(
                    $letter->idPengguna,
                    $letter->id,
                    "Surat {$letter->kodeTracking} Lanjut Tahap Berikutnya",
                    "Surat \"{$letter->judul}\" telah disetujui oleh {$roleLabel} dan diteruskan ke {$nextApproval->roleLabel()}.",
                    'info'
                );

                $this->notifyApproversForStep($letter, $nextApproval);
            } else {
                $letterNumber = $letter->nomorSurat ?: $this->generateLetterNumber($letter);
                $letter->update([
                    'status' => 'disetujui',
                    'nomorSurat' => $letterNumber,
                    'disetujuiPada' => now(),
                    'diarsipkan' => true,
                    'diarsipkanPada' => now(),
                ]);

                $letter->bookings()->where('statusPeminjaman', 'pending')->update([
                    'statusPeminjaman' => 'dipesan',
                ]);

                $this->log(
                    $letter,
                    $actor,
                    "Disetujui Akhir oleh {$roleLabel}",
                    "Surat disetujui secara final dengan Nomor Surat {$letterNumber} dan otomatis masuk Arsip Digital." . ($notes ? " Catatan: {$notes}" : '')
                );

                $this->notifyUser(
                    $letter->idPengguna,
                    $letter->id,
                    "Surat {$letter->kodeTracking} Telah Disetujui!",
                    "Selamat! Surat \"{$letter->judul}\" telah disetujui akhir dengan nomor {$letterNumber}. Anda kini dapat mengunduh PDF surat resmi.",
                    'success'
                );

                // Jika undangan pimpinan ditujukan ke akun tertentu (mis. Direktur), kirim notifikasi undangan masuk
                if ($letter->idPenggunaTujuan && $letter->idPenggunaTujuan !== $actor->id) {
                    $this->notifyUser(
                        $letter->idPenggunaTujuan,
                        $letter->id,
                        "Surat Undangan Masuk dari {$letter->organization->kode}",
                        "Undangan kegiatan \"{$letter->namaKegiatan}\" ({$letter->judul}) telah diverifikasi dan diteruskan kepada Anda.",
                        'info'
                    );
                }
            }
        } elseif ($decision === 'revisi') {
            $currentApproval->update([
                'idPenyetuju' => $actor->id,
                'status' => 'revisi',
                'catatan' => $notes,
                'diprosesPada' => now(),
            ]);

            $letter->update([
                'status' => 'revisi',
            ]);

            $this->log(
                $letter,
                $actor,
                "Diminta Revisi oleh {$roleLabel}",
                $notes ?: 'Mohon perbaiki kelengkapan data atau dokumen pendukung surat.'
            );

            $this->notifyUser(
                $letter->idPengguna,
                $letter->id,
                "Revisi Diperlukan: {$letter->kodeTracking}",
                "Surat \"{$letter->judul}\" dikembalikan oleh {$roleLabel} untuk revisi. Catatan: " . ($notes ?: '-'),
                'warning'
            );
        } elseif ($decision === 'ditolak') {
            $currentApproval->update([
                'idPenyetuju' => $actor->id,
                'status' => 'ditolak',
                'catatan' => $notes,
                'diprosesPada' => now(),
            ]);

            $letter->update([
                'status' => 'ditolak',
            ]);

            $letter->bookings()->whereIn('statusPeminjaman', ['pending', 'dipesan'])->update([
                'statusPeminjaman' => 'dibatalkan',
            ]);

            $this->log(
                $letter,
                $actor,
                "Ditolak oleh {$roleLabel}",
                $notes ?: 'Pengajuan surat ditolak.'
            );

            $this->notifyUser(
                $letter->idPengguna,
                $letter->id,
                "Pengajuan Ditolak: {$letter->kodeTracking}",
                "Surat \"{$letter->judul}\" ditolak oleh {$roleLabel}. Alasan: " . ($notes ?: '-'),
                'danger'
            );
        }
    }

    public function resubmitAfterRevision(Letter $letter, User $actor): void
    {
        $revisedStep = $letter->approvals()
            ->where('status', 'revisi')
            ->orderBy('urutanTahap')
            ->first();

        if (! $revisedStep) {
            $this->initializeApprovalChain($letter, $letter->category, $letter->organization);
            return;
        }

        $letter->approvals()
            ->where('urutanTahap', '>=', $revisedStep->urutanTahap)
            ->update([
                'status' => 'menunggu',
                'idPenyetuju' => null,
                'diprosesPada' => null,
            ]);

        $targetStatus = match ($revisedStep->peranPenyetuju) {
            'admin' => 'diajukan',
            'kaprodi' => 'menunggukaprodi',
            'pembina' => 'menunggupembina',
            'direktur' => 'menunggudirektur',
            default => 'diajukan',
        };

        $letter->update([
            'status' => $targetStatus,
            'tahapSekarang' => $revisedStep->urutanTahap,
        ]);

        $this->log(
            $letter,
            $actor,
            'Diajukan Ulang Setelah Revisi',
            "ORMAWA telah memperbaiki surat dan mengirim ulang ke {$revisedStep->roleLabel()}."
        );

        $this->notifyApproversForStep($letter, $revisedStep->fresh());
    }

    public function checkFacilityConflict(
        Facility $facility,
        Carbon $start,
        Carbon $end,
        int $quantity = 1,
        ?int $ignoreLetterId = null
    ): ?string {
        if ($facility->kondisi !== 'tersedia') {
            return "{$facility->nama} saat ini berstatus \"{$facility->conditionLabel()}\" sehingga tidak dapat dipinjam.";
        }

        $query = LetterFacilityBooking::where('idFasilitas', $facility->id)
            ->whereIn('statusPeminjaman', ['pending', 'dipesan'])
            ->where('waktuMulai', '<', $end)
            ->where('waktuSelesai', '>', $start);

        if ($ignoreLetterId) {
            $query->where('idSurat', '!=', $ignoreLetterId);
        }

        $overlapping = $query->with('letter.organization')->get();

        if ($overlapping->isEmpty()) {
            return null;
        }

        if ($facility->jenis === 'ruangan') {
            $first = $overlapping->first();
            $org = $first->letter?->organization?->kode ?? 'ORMAWA lain';
            $timeRange = $first->waktuMulai->format('d/m/Y H:i') . ' - ' . $first->waktuSelesai->format('H:i');
            return "Jadwal bentrok! {$facility->nama} sudah diajukan/dipesan oleh {$org} pada {$timeRange}.";
        }

        $usedQty = (int) $overlapping->sum('jumlah');
        $availableQty = max(0, $facility->kapasitasJumlah - $usedQty);
        if ($quantity > $availableQty) {
            return "Stok tidak mencukupi! {$facility->nama} hanya tersisa {$availableQty} dari {$facility->kapasitasJumlah} unit pada jadwal tersebut.";
        }

        return null;
    }

    public function log(Letter $letter, ?User $user, string $action, string $description): void
    {
        LetterLog::create([
            'idSurat' => $letter->id,
            'idPengguna' => $user?->id,
            'aksi' => $action,
            'keterangan' => $description,
            'dibuatPada' => now(),
        ]);
    }

    public function notifyUser(int $userId, ?int $letterId, string $title, string $message, string $type = 'info'): void
    {
        AppNotification::create([
            'idPengguna' => $userId,
            'idSurat' => $letterId,
            'judul' => $title,
            'pesan' => $message,
            'jenis' => $type,
        ]);
    }

    public function notifyApproversForStep(Letter $letter, ?LetterApproval $step): void
    {
        if (! $step) {
            return;
        }

        $query = User::where('peran', $step->peranPenyetuju)->where('aktif', true);
        if ($step->peranPenyetuju === 'kaprodi' && $step->idProdiPenyetuju) {
            $query->where('idProdi', $step->idProdiPenyetuju);
        } elseif ($step->peranPenyetuju === 'pembina') {
            if ($step->idOrmawaPenyetuju) {
                $query->where('idOrmawa', $step->idOrmawaPenyetuju);
            } else {
                $query->whereNull('idOrmawa');
            }
        }

        $approvers = $query->get();
        foreach ($approvers as $approver) {
            $this->notifyUser(
                $approver->id,
                $letter->id,
                "Pengajuan Baru Menunggu Persetujuan ({$letter->kodeTracking})",
                "{$letter->organization->kode} mengajukan {$letter->category->nama}: \"{$letter->judul}\".",
                'info'
            );
        }
    }

    private function romanMonth(int $month): string
    {
        return [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ][$month] ?? 'I';
    }
}
