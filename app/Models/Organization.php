<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    protected $table = 'ormawa';

    public const CREATED_AT = 'dibuatPada';
    public const UPDATED_AT = 'diubahPada';

    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'idProdi',
        'deskripsi',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'idProdi');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'idOrmawa');
    }

    public function letters()
    {
        return $this->hasMany(Letter::class, 'idOrmawa');
    }
}
