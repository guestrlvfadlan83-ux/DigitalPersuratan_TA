<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persetujuansurat', function (Blueprint $table) {
            if (! Schema::hasColumn('persetujuansurat', 'idOrmawaPenyetuju')) {
                $table->foreignId('idOrmawaPenyetuju')
                    ->nullable()
                    ->after('idProdiPenyetuju')
                    ->constrained('ormawa')
                    ->nullOnDelete();
            }
        });

        // Tambahkan akun Pembina untuk masing-masing HMJ PEI jika belum ada
        $hmjList = [
            ['kode' => 'HMTRPL',       'email' => 'pembina.hmtrpl@pei.ac.id',       'nama' => 'Pembina HMTRPL',       'nidn' => 'PMB-HMTRPL'],
            ['kode' => 'HMM PEI',      'email' => 'pembina.hmm@pei.ac.id',          'nama' => 'Pembina HMM PEI',      'nidn' => 'PMB-HMM'],
            ['kode' => 'HME',          'email' => 'pembina.hme@pei.ac.id',          'nama' => 'Pembina HME',          'nidn' => 'PMB-HME'],
            ['kode' => 'HIMANIKATRON', 'email' => 'pembina.himanikatron@pei.ac.id', 'nama' => 'Pembina HIMANIKATRON', 'nidn' => 'PMB-HMK'],
        ];

        $now = now();
        $password = Hash::make('password123');

        foreach ($hmjList as $idx => $item) {
            $org = DB::table('ormawa')->where('kode', $item['kode'])->first();
            if (! $org) {
                continue;
            }

            $exists = DB::table('pengguna')->where('email', $item['email'])->exists();
            if (! $exists) {
                DB::table('pengguna')->insert([
                    'nama' => $item['nama'],
                    'email' => $item['email'],
                    'nimNidn' => $item['nidn'],
                    'telepon' => '08120000010' . ($idx + 1),
                    'peran' => 'pembina',
                    'idOrmawa' => $org->id,
                    'idProdi' => $org->idProdi,
                    'aktif' => true,
                    'kataSandi' => $password,
                    'dibuatPada' => $now,
                    'diubahPada' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('pengguna')->whereIn('email', [
            'pembina.hmtrpl@pei.ac.id',
            'pembina.hmm@pei.ac.id',
            'pembina.hme@pei.ac.id',
            'pembina.himanikatron@pei.ac.id',
        ])->delete();

        Schema::table('persetujuansurat', function (Blueprint $table) {
            if (Schema::hasColumn('persetujuansurat', 'idOrmawaPenyetuju')) {
                $table->dropConstrainedForeignId('idOrmawaPenyetuju');
            }
        });
    }
};
