<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LetterApproval extends Model
{
    protected $table = 'persetujuansurat';

    public const CREATED_AT = 'dibuatPada';
    public const UPDATED_AT = 'diubahPada';

    protected $fillable = [
        'idSurat',
        'urutanTahap',
        'peranPenyetuju',
        'idProdiPenyetuju',
        'idOrmawaPenyetuju',
        'idPenyetuju',
        'status',
        'catatan',
        'diprosesPada',
    ];

    protected function casts(): array
    {
        return [
            'diprosesPada' => 'datetime',
        ];
    }

    public function letter()
    {
        return $this->belongsTo(Letter::class, 'idSurat');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'idPenyetuju');
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'idProdiPenyetuju');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'idOrmawaPenyetuju');
    }

    public function roleLabel(): string
    {
        return match ($this->peranPenyetuju) {
            'admin' => 'Staf Admin (Verifikasi Awal)',
            'kaprodi' => 'Kaprodi' . ($this->prodi ? ' ' . $this->prodi->kode : ''),
            'pembina' => $this->organization ? 'Pembina ' . $this->organization->kode : 'Pembina Kemahasiswaan',
            'direktur' => 'Direktur PEI',
            default => ucfirst($this->peranPenyetuju),
        };
    }
}
