<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Letter extends Model
{
    protected $table = 'surat';

    public const CREATED_AT = 'dibuatPada';
    public const UPDATED_AT = 'diubahPada';

    protected $fillable = [
        'kodeTracking',
        'nomorSurat',
        'idPengguna',
        'idOrmawa',
        'idKategoriSurat',
        'judul',
        'tujuan',
        'jenisTujuanUndangan',
        'idOrmawaTujuan',
        'idPenggunaTujuan',
        'namaKegiatan',
        'tanggalMulai',
        'tanggalSelesai',
        'jamMulai',
        'jamSelesai',
        'lokasiKegiatan',
        'nominalDana',
        'isiSurat',
        'status',
        'tahapSekarang',
        'diajukanPada',
        'disetujuiPada',
        'diarsipkan',
        'diarsipkanPada',
    ];

    protected function casts(): array
    {
        return [
            'tanggalMulai' => 'date',
            'tanggalSelesai' => 'date',
            'nominalDana' => 'decimal:2',
            'diajukanPada' => 'datetime',
            'disetujuiPada' => 'datetime',
            'diarsipkanPada' => 'datetime',
            'diarsipkan' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'idPengguna');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'idOrmawa');
    }

    public function targetOrganization()
    {
        return $this->belongsTo(Organization::class, 'idOrmawaTujuan');
    }

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'idPenggunaTujuan');
    }

    public function isDirectInvitation(): bool
    {
        return in_array($this->jenisTujuanUndangan, ['ormawa', 'personal'], true);
    }

    public function isIncomingInvitationFor(User $user): bool
    {
        return ($user->peran === 'ormawa' && $this->idOrmawaTujuan && $this->idOrmawaTujuan === $user->idOrmawa)
            || ($this->idPenggunaTujuan && $this->idPenggunaTujuan === $user->id);
    }

    public function category()
    {
        return $this->belongsTo(LetterCategory::class, 'idKategoriSurat');
    }

    public function attachments()
    {
        return $this->hasMany(LetterAttachment::class, 'idSurat');
    }

    public function bookings()
    {
        return $this->hasMany(LetterFacilityBooking::class, 'idSurat');
    }

    public function approvals()
    {
        return $this->hasMany(LetterApproval::class, 'idSurat')->orderBy('urutanTahap');
    }

    public function logs()
    {
        return $this->hasMany(LetterLog::class, 'idSurat')->orderByDesc('dibuatPada')->orderByDesc('id');
    }

    public function currentApproval(): ?LetterApproval
    {
        return $this->approvals()->where('urutanTahap', $this->tahapSekarang)->first();
    }

    public function canBeActedBy(User $user): bool
    {
        if (in_array($this->status, ['disetujui', 'ditolak', 'revisi', 'draft'], true)) {
            return false;
        }

        $current = $this->currentApproval();
        if (! $current || $current->status !== 'menunggu') {
            return false;
        }

        if ($current->peranPenyetuju !== $user->peran) {
            return false;
        }

        if ($user->peran === 'kaprodi' && $current->idProdiPenyetuju && $user->idProdi !== $current->idProdiPenyetuju) {
            return false;
        }

        if ($user->peran === 'pembina') {
            if ($current->idOrmawaPenyetuju) {
                return $user->idOrmawa === $current->idOrmawaPenyetuju;
            }
            return is_null($user->idOrmawa);
        }

        return true;
    }

    public function statusLabel(?User $viewer = null): string
    {
        $viewer = $viewer ?? Auth::user();

        if ($this->status === 'disetujui' && $viewer && $this->isIncomingInvitationFor($viewer)) {
            return 'Diterima';
        }

        return match ($this->status) {
            'draft' => 'Draft',
            'diajukan' => 'Diajukan (Menunggu Staf Admin)',
            'verifikasiadmin' => 'Verifikasi Staf Admin',
            'menunggukaprodi' => 'Menunggu Persetujuan Kaprodi',
            'menunggupembina' => ($orgKode = $this->currentApproval()?->organization?->kode)
                ? "Menunggu Persetujuan Pembina {$orgKode}"
                : 'Menunggu Persetujuan Pembina Kemahasiswaan',
            'menunggudirektur' => 'Menunggu Persetujuan Direktur',
            'revisi' => 'Perlu Revisi',
            'disetujui' => match ($this->jenisTujuanUndangan) {
                'ormawa' => 'Terkirim Langsung ke ORMAWA',
                'personal' => 'Terkirim Langsung (Personal)',
                default => 'Disetujui / Selesai',
            },
            'ditolak' => 'Ditolak',
            default => ucfirst($this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'disetujui' => 'bg-label-success',
            'ditolak' => 'bg-label-danger',
            'revisi' => 'bg-label-warning',
            'diajukan', 'verifikasiadmin' => 'bg-label-info',
            'menunggukaprodi', 'menunggupembina', 'menunggudirektur' => 'bg-label-primary',
            default => 'bg-label-secondary',
        };
    }
}
