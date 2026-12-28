<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prodi extends Model
{
    protected $table = 'prodi';

    public const CREATED_AT = 'dibuatPada';
    public const UPDATED_AT = 'diubahPada';

    protected $fillable = ['kode', 'nama'];

    public function organizations()
    {
        return $this->hasMany(Organization::class, 'idProdi');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'idProdi');
    }
}
