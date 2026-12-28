<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `surat` MODIFY COLUMN `jenisTujuanUndangan` ENUM('ormawa', 'personal', 'pimpinan') NULL");
        }

        Schema::table('surat', function (Blueprint $table) {
            if (! Schema::hasColumn('surat', 'idPenggunaTujuan')) {
                $table->foreignId('idPenggunaTujuan')
                    ->nullable()
                    ->after('idOrmawaTujuan')
                    ->constrained('pengguna')
                    ->nullOnDelete();
            }
        });

        DB::table('kategorisurat')
            ->where('kode', 'SUD')
            ->update([
                'deskripsi' => 'Undangan ke sesama ORMAWA atau undangan personal langsung terkirim tanpa berjenjang; undangan ke Direktur/Wadir cukup persetujuan Staf Admin.',
            ]);
    }

    public function down(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            if (Schema::hasColumn('surat', 'idPenggunaTujuan')) {
                $table->dropConstrainedForeignId('idPenggunaTujuan');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("UPDATE `surat` SET `jenisTujuanUndangan` = 'ormawa' WHERE `jenisTujuanUndangan` = 'personal'");
            DB::statement("ALTER TABLE `surat` MODIFY COLUMN `jenisTujuanUndangan` ENUM('ormawa', 'pimpinan') NULL");
        }
    }
};
