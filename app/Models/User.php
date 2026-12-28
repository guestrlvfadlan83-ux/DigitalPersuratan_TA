<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'pengguna';

    public const CREATED_AT = 'dibuatPada';
    public const UPDATED_AT = 'diubahPada';

    protected $fillable = [
        'nama',
        'email',
        'nimNidn',
        'telepon',
        'peran',
        'idOrmawa',
        'idProdi',
        'aktif',
        'kataSandi',
    ];

    protected $hidden = [
        'kataSandi',
        'tokenIngat',
    ];

    protected function casts(): array
    {
        return [
            'emailTerverifikasiPada' => 'datetime',
            'kataSandi' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'kataSandi';
    }

    public function getRememberTokenName(): string
    {
        return 'tokenIngat';
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'idOrmawa');
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'idProdi');
    }

    public function letters()
    {
        return $this->hasMany(Letter::class, 'idPengguna');
    }

    public function approvals()
    {
        return $this->hasMany(LetterApproval::class, 'idPenyetuju');
    }

    public function appNotifications()
    {
        return $this->hasMany(AppNotification::class, 'idPengguna')->latest('dibuatPada');
    }

    public function unreadNotificationsCount(): int
    {
        return $this->appNotifications()->whereNull('dibacaPada')->count();
    }

    public function isPembinaHmj(): bool
    {
        return $this->peran === 'pembina' && ! is_null($this->idOrmawa);
    }

    public function roleLabel(): string
    {
        return match ($this->peran) {
            'ormawa' => 'Organisasi Mahasiswa (ORMAWA)',
            'admin' => 'Staf Admin',
            'pembina' => $this->idOrmawa && $this->organization
                ? 'Pembina ' . $this->organization->kode
                : 'Pembina Kemahasiswaan',
            'kaprodi' => 'Ketua Program Studi (Kaprodi)',
            'direktur' => 'Direktur',
            default => ucfirst($this->peran),
        };
    }

    public function isApprover(): bool
    {
        return in_array($this->peran, ['admin', 'kaprodi', 'pembina', 'direktur'], true);
    }
}
