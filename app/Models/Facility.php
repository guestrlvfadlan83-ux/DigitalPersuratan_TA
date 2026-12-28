<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Facility extends Model
{
    protected $table = 'fasilitas';

    public const CREATED_AT = 'dibuatPada';
    public const UPDATED_AT = 'diubahPada';

    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'lokasi',
        'kapasitasJumlah',
        'kondisi',
        'deskripsi',
    ];

    public function bookings()
    {
        return $this->hasMany(LetterFacilityBooking::class, 'idFasilitas');
    }

    public function activeBookings()
    {
        return $this->hasMany(LetterFacilityBooking::class, 'idFasilitas')
            ->whereIn('statusPeminjaman', ['pending', 'dipesan'])
            ->where('waktuSelesai', '>=', now())
            ->orderBy('waktuMulai');
    }

    public function typeLabel(): string
    {
        return $this->jenis === 'ruangan' ? 'Ruangan / Workshop' : 'Fasilitas & Perlengkapan';
    }

    public function conditionLabel(): string
    {
        return match ($this->kondisi) {
            'tersedia' => 'Tersedia',
            'perbaikan' => 'Dalam Perbaikan',
            'tidakaktif' => 'Tidak Aktif',
            default => ucfirst($this->kondisi),
        };
    }
}
