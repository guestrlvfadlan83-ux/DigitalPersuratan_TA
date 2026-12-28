<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->enum('jenisTujuanUndangan', ['ormawa', 'pimpinan'])->nullable()->after('tujuan');
            $table->foreignId('idOrmawaTujuan')->nullable()->after('jenisTujuanUndangan')->constrained('ormawa')->nullOnDelete();
        });

        // Surat Undangan ke pimpinan hanya butuh persetujuan Staf Admin (tidak berjenjang)
        DB::table('kategorisurat')
            ->where('kode', 'SUD')
            ->update([
                'butuhKaprodi' => false,
                'butuhPembina' => false,
                'butuhDirektur' => false,
                'deskripsi' => 'Surat undangan ke sesama ORMAWA langsung terkirim tanpa berjenjang; undangan ke Direktur/Wadir 1/Wadir 2 cukup persetujuan Staf Admin.',
            ]);
    }

    public function down(): void
    {
        Schema::table('surat', function (Blueprint $table) {
            $table->dropConstrainedForeignId('idOrmawaTujuan');
            $table->dropColumn('jenisTujuanUndangan');
        });
    }
};
