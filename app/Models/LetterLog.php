<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LetterLog extends Model
{
    protected $table = 'logsurat';

    public $timestamps = false;

    protected $fillable = [
        'idSurat',
        'idPengguna',
        'aksi',
        'keterangan',
        'dibuatPada',
    ];

    protected function casts(): array
    {
        return [
            'dibuatPada' => 'datetime',
        ];
    }

    public function letter()
    {
        return $this->belongsTo(Letter::class, 'idSurat');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'idPengguna');
    }
}
