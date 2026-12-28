<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\LetterCategory;
use App\Models\Organization;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Program Studi Politeknik Enjinering Indorama
        $prodiTrpl = Prodi::create(['kode' => 'TRPL', 'nama' => 'Teknologi Rekayasa Perangkat Lunak']);
        $prodiTl   = Prodi::create(['kode' => 'TL',   'nama' => 'Teknologi Listrik']);
        $prodiTrm  = Prodi::create(['kode' => 'TRM',  'nama' => 'Teknologi Rekayasa Manufaktur']);
        $prodiTrmk = Prodi::create(['kode' => 'TRMK', 'nama' => 'Teknologi Rekayasa Mekatronika']);

        // 2. Organisasi Mahasiswa (BEM & HMJ) Politeknik Enjinering Indorama
        $bem = Organization::create([
            'kode' => 'BEM PEI',
            'nama' => 'Badan Eksekutif Mahasiswa Politeknik Enjinering Indorama',
            'jenis' => 'BEM',
            'idProdi' => null,
            'deskripsi' => 'Lembaga eksekutif mahasiswa tingkat kampus Politeknik Enjinering Indorama.',
        ]);

        $hmtrpl = Organization::create([
            'kode' => 'HMTRPL',
            'nama' => 'Himpunan Mahasiswa Teknologi Rekayasa Perangkat Lunak',
            'jenis' => 'HMJ',
            'idProdi' => $prodiTrpl->id,
            'deskripsi' => 'Himpunan mahasiswa Program Studi Teknologi Rekayasa Perangkat Lunak.',
        ]);

        $hmm = Organization::create([
            'kode' => 'HMM PEI',
            'nama' => 'Himpunan Mahasiswa Mesin',
            'jenis' => 'HMJ',
            'idProdi' => $prodiTrm->id,
            'deskripsi' => 'Himpunan mahasiswa Program Studi Teknologi Rekayasa Manufaktur / Mesin.',
        ]);

        $hme = Organization::create([
            'kode' => 'HME',
            'nama' => 'Himpunan Mahasiswa Elektro',
            'jenis' => 'HMJ',
            'idProdi' => $prodiTl->id,
            'deskripsi' => 'Himpunan mahasiswa Program Studi Teknologi Listrik / Elektro.',
        ]);

        $himanikatron = Organization::create([
            'kode' => 'HIMANIKATRON',
            'nama' => 'Himpunan Mahasiswa Mekatronika',
            'jenis' => 'HMJ',
            'idProdi' => $prodiTrmk->id,
            'deskripsi' => 'Himpunan mahasiswa Program Studi Teknologi Rekayasa Mekatronika.',
        ]);

        // 3. Akun Pengguna (5 Role Sesuai Proposal)
        $password = Hash::make('password123');

        User::create([
            'nama' => 'Staf Administrasi PEI',
            'email' => 'admin@pei.ac.id',
            'nimNidn' => 'ADM-001',
            'telepon' => '081200000001',
            'peran' => 'admin',
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Direktur Politeknik Enjinering Indorama',
            'email' => 'direktur@pei.ac.id',
            'nimNidn' => 'DIR-001',
            'telepon' => '081200000002',
            'peran' => 'direktur',
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Pembina Kemahasiswaan PEI',
            'email' => 'pembina@pei.ac.id',
            'nimNidn' => 'PMB-001',
            'telepon' => '081200000003',
            'peran' => 'pembina',
            'kataSandi' => $password,
        ]);

        // Pembina masing-masing HMJ PEI
        User::create([
            'nama' => 'Pembina HMTRPL',
            'email' => 'pembina.hmtrpl@pei.ac.id',
            'nimNidn' => 'PMB-HMTRPL',
            'telepon' => '081200000101',
            'peran' => 'pembina',
            'idOrmawa' => $hmtrpl->id,
            'idProdi' => $prodiTrpl->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Pembina HMM PEI',
            'email' => 'pembina.hmm@pei.ac.id',
            'nimNidn' => 'PMB-HMM',
            'telepon' => '081200000102',
            'peran' => 'pembina',
            'idOrmawa' => $hmm->id,
            'idProdi' => $prodiTrm->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Pembina HME',
            'email' => 'pembina.hme@pei.ac.id',
            'nimNidn' => 'PMB-HME',
            'telepon' => '081200000103',
            'peran' => 'pembina',
            'idOrmawa' => $hme->id,
            'idProdi' => $prodiTl->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Pembina HIMANIKATRON',
            'email' => 'pembina.himanikatron@pei.ac.id',
            'nimNidn' => 'PMB-HMK',
            'telepon' => '081200000104',
            'peran' => 'pembina',
            'idOrmawa' => $himanikatron->id,
            'idProdi' => $prodiTrmk->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Kaprodi Teknologi Rekayasa Perangkat Lunak',
            'email' => 'kaprodi.trpl@pei.ac.id',
            'nimNidn' => '1017088502',
            'telepon' => '081200000004',
            'peran' => 'kaprodi',
            'idProdi' => $prodiTrpl->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Kaprodi Teknologi Listrik',
            'email' => 'kaprodi.tl@pei.ac.id',
            'nimNidn' => 'KPD-TL01',
            'telepon' => '081200000005',
            'peran' => 'kaprodi',
            'idProdi' => $prodiTl->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Kaprodi Teknologi Rekayasa Manufaktur',
            'email' => 'kaprodi.trm@pei.ac.id',
            'nimNidn' => 'KPD-TRM01',
            'telepon' => '081200000006',
            'peran' => 'kaprodi',
            'idProdi' => $prodiTrm->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Kaprodi Teknologi Rekayasa Mekatronika',
            'email' => 'kaprodi.trmk@pei.ac.id',
            'nimNidn' => 'KPD-TRMK01',
            'telepon' => '081200000007',
            'peran' => 'kaprodi',
            'idProdi' => $prodiTrmk->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Fadlan Maulana Rahman (HMTRPL)',
            'email' => 'hmtrpl@pei.ac.id',
            'nimNidn' => '202304015',
            'telepon' => '081234567890',
            'peran' => 'ormawa',
            'idOrmawa' => $hmtrpl->id,
            'idProdi' => $prodiTrpl->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Pengurus BEM PEI',
            'email' => 'bem@pei.ac.id',
            'nimNidn' => '202300001',
            'telepon' => '081234567891',
            'peran' => 'ormawa',
            'idOrmawa' => $bem->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Pengurus HMM PEI',
            'email' => 'hmm@pei.ac.id',
            'nimNidn' => '202301001',
            'telepon' => '081234567892',
            'peran' => 'ormawa',
            'idOrmawa' => $hmm->id,
            'idProdi' => $prodiTrm->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Pengurus HME',
            'email' => 'hme@pei.ac.id',
            'nimNidn' => '202302001',
            'telepon' => '081234567893',
            'peran' => 'ormawa',
            'idOrmawa' => $hme->id,
            'idProdi' => $prodiTl->id,
            'kataSandi' => $password,
        ]);

        User::create([
            'nama' => 'Pengurus HIMANIKATRON',
            'email' => 'himanikatron@pei.ac.id',
            'nimNidn' => '202303001',
            'telepon' => '081234567894',
            'peran' => 'ormawa',
            'idOrmawa' => $himanikatron->id,
            'idProdi' => $prodiTrmk->id,
            'kataSandi' => $password,
        ]);

        // 4. 5 Kategori Surat Utama Sesuai Batasan Masalah Proposal
        LetterCategory::create([
            'kode' => 'SIK',
            'nama' => 'Surat Izin Kegiatan',
            'slug' => 'surat-izin-kegiatan',
            'deskripsi' => 'Pengajuan izin pelaksanaan kegiatan organisasi mahasiswa di dalam maupun luar lingkungan kampus PEI.',
            'butuhProposal' => true,
            'butuhKaprodi' => true,
            'butuhPembina' => true,
            'butuhDirektur' => true,
        ]);

        LetterCategory::create([
            'kode' => 'SPR',
            'nama' => 'Surat Peminjaman Ruangan',
            'slug' => 'surat-peminjaman-ruangan',
            'deskripsi' => 'Pengajuan peminjaman ruangan kelas atau workshop di Politeknik Enjinering Indorama.',
            'butuhRuangan' => true,
            'butuhKaprodi' => true,
            'butuhPembina' => true,
            'butuhDirektur' => true,
        ]);

        LetterCategory::create([
            'kode' => 'SPF',
            'nama' => 'Surat Peminjaman Fasilitas',
            'slug' => 'surat-peminjaman-fasilitas',
            'deskripsi' => 'Pengajuan peminjaman perlengkapan dan fasilitas penunjang kegiatan organisasi mahasiswa.',
            'butuhFasilitas' => true,
            'butuhKaprodi' => true,
            'butuhPembina' => true,
            'butuhDirektur' => false,
        ]);

        LetterCategory::create([
            'kode' => 'SPD',
            'nama' => 'Surat Permohonan Dana',
            'slug' => 'surat-permohonan-dana',
            'deskripsi' => 'Pengajuan permohonan bantuan dana kegiatan dengan melampirkan proposal dan rincian anggaran.',
            'butuhDana' => true,
            'butuhProposal' => true,
            'butuhKaprodi' => true,
            'butuhPembina' => true,
            'butuhDirektur' => true,
        ]);

        LetterCategory::create([
            'kode' => 'SUD',
            'nama' => 'Surat Undangan',
            'slug' => 'surat-undangan',
            'deskripsi' => 'Undangan ke sesama ORMAWA atau undangan personal langsung terkirim tanpa berjenjang; undangan ke Direktur/Wadir cukup persetujuan Staf Admin.',
            'butuhKaprodi' => false,
            'butuhPembina' => false,
            'butuhDirektur' => false,
        ]);

        // 5. Ruangan & Workshop PEI
        Facility::create([
            'kode' => 'R-A7',
            'nama' => 'Ruangan A7',
            'jenis' => 'ruangan',
            'lokasi' => 'Gedung A',
            'kapasitasJumlah' => 40,
            'kondisi' => 'tersedia',
            'deskripsi' => 'Ruang kelas/pertemuan Gedung A.',
        ]);

        for ($i = 1; $i <= 8; $i++) {
            Facility::create([
                'kode' => "R-B{$i}",
                'nama' => "Ruangan B{$i}",
                'jenis' => 'ruangan',
                'lokasi' => 'Gedung B',
                'kapasitasJumlah' => 35,
                'kondisi' => 'tersedia',
                'deskripsi' => "Ruangan B{$i} Gedung B Politeknik Enjinering Indorama.",
            ]);
        }

        Facility::create([
            'kode' => 'R-F7',
            'nama' => 'Ruangan F7',
            'jenis' => 'ruangan',
            'lokasi' => 'Gedung F',
            'kapasitasJumlah' => 50,
            'kondisi' => 'tersedia',
            'deskripsi' => 'Ruangan F7 Gedung F Politeknik Enjinering Indorama.',
        ]);

        Facility::create([
            'kode' => 'WS-MSN',
            'nama' => 'Workshop Mesin',
            'jenis' => 'ruangan',
            'lokasi' => 'Area Workshop PEI',
            'kapasitasJumlah' => 30,
            'kondisi' => 'tersedia',
            'deskripsi' => 'Workshop praktik manufaktur dan permesinan PEI.',
        ]);

        Facility::create([
            'kode' => 'WS-LST',
            'nama' => 'Workshop Listrik',
            'jenis' => 'ruangan',
            'lokasi' => 'Area Workshop PEI',
            'kapasitasJumlah' => 30,
            'kondisi' => 'tersedia',
            'deskripsi' => 'Workshop praktik teknologi listrik PEI.',
        ]);

        Facility::create([
            'kode' => 'WS-ELK',
            'nama' => 'Workshop Elektro',
            'jenis' => 'ruangan',
            'lokasi' => 'Area Workshop PEI',
            'kapasitasJumlah' => 30,
            'kondisi' => 'tersedia',
            'deskripsi' => 'Workshop praktik elektronika PEI.',
        ]);
    }
}
