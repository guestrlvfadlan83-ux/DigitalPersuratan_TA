<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LetterCategory extends Model
{
    protected $table = 'kategorisurat';

    public const CREATED_AT = 'dibuatPada';
    public const UPDATED_AT = 'diubahPada';

    protected $fillable = [
        'kode',
        'nama',
        'slug',
        'deskripsi',
        'butuhRuangan',
        'butuhFasilitas',
        'butuhDana',
        'butuhProposal',
        'butuhKaprodi',
        'butuhPembina',
        'butuhDirektur',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'butuhRuangan' => 'boolean',
            'butuhFasilitas' => 'boolean',
            'butuhDana' => 'boolean',
            'butuhProposal' => 'boolean',
            'butuhKaprodi' => 'boolean',
            'butuhPembina' => 'boolean',
            'butuhDirektur' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function letters()
    {
        return $this->hasMany(Letter::class, 'idKategoriSurat');
    }
}
