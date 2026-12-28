<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $table = 'notifikasi';

    public const CREATED_AT = 'dibuatPada';
    public const UPDATED_AT = 'diubahPada';

    protected $fillable = [
        'idPengguna',
        'idSurat',
        'judul',
        'pesan',
        'jenis',
        'dibacaPada',
    ];

    protected function casts(): array
    {
        return [
            'dibacaPada' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'idPengguna');
    }

    public function letter()
    {
        return $this->belongsTo(Letter::class, 'idSurat');
    }
}
