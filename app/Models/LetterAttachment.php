<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LetterAttachment extends Model
{
    protected $table = 'lampiransurat';

    public const CREATED_AT = 'dibuatPada';
    public const UPDATED_AT = 'diubahPada';

    protected $fillable = [
        'idSurat',
        'namaFile',
        'jalurFile',
        'jenisFile',
        'ukuranFile',
        'diunggahOleh',
    ];

    public function letter()
    {
        return $this->belongsTo(Letter::class, 'idSurat');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'diunggahOleh');
    }

    public function fileTypeLabel(): string
    {
        return match ($this->jenisFile) {
            'proposal' => 'Proposal Kegiatan',
            'draftsurat' => 'Draft / Lampiran Surat',
            default => 'Dokumen Pendukung',
        };
    }

    public function formattedSize(): string
    {
        $bytes = (int) $this->ukuranFile;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        return number_format(max($bytes, 1024) / 1024, 1) . ' KB';
    }
}
