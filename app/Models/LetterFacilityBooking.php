<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LetterFacilityBooking extends Model
{
    protected $table = 'peminjamanfasilitas';

    public const CREATED_AT = 'dibuatPada';
    public const UPDATED_AT = 'diubahPada';

    protected $fillable = [
        'idSurat',
        'idFasilitas',
        'jumlah',
        'waktuMulai',
        'waktuSelesai',
        'statusPeminjaman',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'waktuMulai' => 'datetime',
            'waktuSelesai' => 'datetime',
        ];
    }

    public function letter()
    {
        return $this->belongsTo(Letter::class, 'idSurat');
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class, 'idFasilitas');
    }

    public function statusLabel(): string
    {
        return match ($this->statusPeminjaman) {
            'pending' => 'Menunggu Persetujuan',
            'dipesan' => 'Terkonfirmasi / Dipakai',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst($this->statusPeminjaman),
        };
    }
}
