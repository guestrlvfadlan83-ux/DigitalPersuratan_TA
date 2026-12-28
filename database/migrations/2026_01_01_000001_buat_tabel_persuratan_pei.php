<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prodi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->timestamp('dibuatPada')->nullable();
            $table->timestamp('diubahPada')->nullable();
        });

        Schema::create('ormawa', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->enum('jenis', ['BEM', 'HMJ', 'UKM']);
            $table->foreignId('idProdi')->nullable()->constrained('prodi')->nullOnDelete();
            $table->text('deskripsi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamp('dibuatPada')->nullable();
            $table->timestamp('diubahPada')->nullable();
        });

        Schema::create('pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('email')->unique();
            $table->timestamp('emailTerverifikasiPada')->nullable();
            $table->string('nimNidn', 30)->nullable();
            $table->string('telepon', 25)->nullable();
            $table->enum('peran', ['ormawa', 'admin', 'pembina', 'kaprodi', 'direktur'])->default('ormawa');
            $table->foreignId('idOrmawa')->nullable()->constrained('ormawa')->nullOnDelete();
            $table->foreignId('idProdi')->nullable()->constrained('prodi')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->string('kataSandi');
            $table->string('tokenIngat', 100)->nullable();
            $table->timestamp('dibuatPada')->nullable();
            $table->timestamp('diubahPada')->nullable();
        });

        Schema::create('kategorisurat', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 15)->unique();
            $table->string('nama');
            $table->string('slug')->unique();
            $table->text('deskripsi')->nullable();
            $table->boolean('butuhRuangan')->default(false);
            $table->boolean('butuhFasilitas')->default(false);
            $table->boolean('butuhDana')->default(false);
            $table->boolean('butuhProposal')->default(false);
            $table->boolean('butuhKaprodi')->default(true);
            $table->boolean('butuhPembina')->default(true);
            $table->boolean('butuhDirektur')->default(true);
            $table->boolean('aktif')->default(true);
            $table->timestamp('dibuatPada')->nullable();
            $table->timestamp('diubahPada')->nullable();
        });

        Schema::create('fasilitas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 25)->unique();
            $table->string('nama');
            $table->enum('jenis', ['ruangan', 'fasilitas']);
            $table->string('lokasi')->nullable();
            $table->unsignedInteger('kapasitasJumlah')->default(1);
            $table->enum('kondisi', ['tersedia', 'perbaikan', 'tidakaktif'])->default('tersedia');
            $table->text('deskripsi')->nullable();
            $table->timestamp('dibuatPada')->nullable();
            $table->timestamp('diubahPada')->nullable();
        });

        Schema::create('surat', function (Blueprint $table) {
            $table->id();
            $table->string('kodeTracking', 30)->unique();
            $table->string('nomorSurat', 80)->nullable()->unique();
            $table->foreignId('idPengguna')->constrained('pengguna')->cascadeOnDelete();
            $table->foreignId('idOrmawa')->constrained('ormawa')->cascadeOnDelete();
            $table->foreignId('idKategoriSurat')->constrained('kategorisurat')->restrictOnDelete();
            $table->string('judul');
            $table->string('tujuan')->default('Direktur Politeknik Enjinering Indorama');
            $table->string('namaKegiatan');
            $table->date('tanggalMulai')->nullable();
            $table->date('tanggalSelesai')->nullable();
            $table->time('jamMulai')->nullable();
            $table->time('jamSelesai')->nullable();
            $table->string('lokasiKegiatan')->nullable();
            $table->decimal('nominalDana', 15, 2)->nullable();
            $table->text('isiSurat');
            $table->enum('status', [
                'draft',
                'diajukan',
                'verifikasiadmin',
                'menunggukaprodi',
                'menunggupembina',
                'menunggudirektur',
                'revisi',
                'disetujui',
                'ditolak',
            ])->default('diajukan');
            $table->unsignedTinyInteger('tahapSekarang')->default(1);
            $table->timestamp('diajukanPada')->nullable();
            $table->timestamp('disetujuiPada')->nullable();
            $table->boolean('diarsipkan')->default(false);
            $table->timestamp('diarsipkanPada')->nullable();
            $table->timestamp('dibuatPada')->nullable();
            $table->timestamp('diubahPada')->nullable();
        });

        Schema::create('lampiransurat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idSurat')->constrained('surat')->cascadeOnDelete();
            $table->string('namaFile');
            $table->string('jalurFile');
            $table->enum('jenisFile', ['proposal', 'lampiranlain', 'draftsurat'])->default('lampiranlain');
            $table->unsignedBigInteger('ukuranFile')->default(0);
            $table->foreignId('diunggahOleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->timestamp('dibuatPada')->nullable();
            $table->timestamp('diubahPada')->nullable();
        });

        Schema::create('peminjamanfasilitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idSurat')->constrained('surat')->cascadeOnDelete();
            $table->foreignId('idFasilitas')->constrained('fasilitas')->restrictOnDelete();
            $table->unsignedInteger('jumlah')->default(1);
            $table->dateTime('waktuMulai');
            $table->dateTime('waktuSelesai');
            $table->enum('statusPeminjaman', ['pending', 'dipesan', 'selesai', 'dibatalkan'])->default('pending');
            $table->string('catatan')->nullable();
            $table->timestamp('dibuatPada')->nullable();
            $table->timestamp('diubahPada')->nullable();
        });

        Schema::create('persetujuansurat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idSurat')->constrained('surat')->cascadeOnDelete();
            $table->unsignedTinyInteger('urutanTahap');
            $table->enum('peranPenyetuju', ['admin', 'kaprodi', 'pembina', 'direktur']);
            $table->foreignId('idProdiPenyetuju')->nullable()->constrained('prodi')->nullOnDelete();
            $table->foreignId('idPenyetuju')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->enum('status', ['menunggu', 'disetujui', 'revisi', 'ditolak'])->default('menunggu');
            $table->text('catatan')->nullable();
            $table->timestamp('diprosesPada')->nullable();
            $table->timestamp('dibuatPada')->nullable();
            $table->timestamp('diubahPada')->nullable();
        });

        Schema::create('logsurat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idSurat')->constrained('surat')->cascadeOnDelete();
            $table->foreignId('idPengguna')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->string('aksi');
            $table->text('keterangan');
            $table->timestamp('dibuatPada')->useCurrent();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idPengguna')->constrained('pengguna')->cascadeOnDelete();
            $table->foreignId('idSurat')->nullable()->constrained('surat')->cascadeOnDelete();
            $table->string('judul');
            $table->text('pesan');
            $table->enum('jenis', ['info', 'success', 'warning', 'danger'])->default('info');
            $table->timestamp('dibacaPada')->nullable();
            $table->timestamp('dibuatPada')->nullable();
            $table->timestamp('diubahPada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('logsurat');
        Schema::dropIfExists('persetujuansurat');
        Schema::dropIfExists('peminjamanfasilitas');
        Schema::dropIfExists('lampiransurat');
        Schema::dropIfExists('surat');
        Schema::dropIfExists('fasilitas');
        Schema::dropIfExists('kategorisurat');
        Schema::dropIfExists('pengguna');
        Schema::dropIfExists('ormawa');
        Schema::dropIfExists('prodi');
    }
};
