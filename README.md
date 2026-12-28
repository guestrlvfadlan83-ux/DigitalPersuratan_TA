# SIMPERSURATAN ORMAWA PEI

**Sistem Layanan Digital Persuratan Organisasi Mahasiswa Berbasis Web**  
Studi Kasus: **Politeknik Enjinering Indorama (PEI)**  
Tugas Akhir — **Fadlan Maulana Rahman (202304015)**, Program Studi Teknologi Rekayasa Perangkat Lunak.

---

## Fitur Utama
- **Pengajuan 5 Kategori Surat:** Surat Izin Kegiatan (`SIK`), Surat Peminjaman Ruangan (`SPR`), Surat Peminjaman Fasilitas (`SPF`), Surat Permohonan Dana (`SPD`), dan Surat Undangan (`SUD`) dengan pilihan tujuan internal kampus berbasis *dropdown*.
- **3 Pola Alur Disposisi Otomatis:**
  1. **Persetujuan Berjenjang (`SIK`, `SPR`, `SPF`, `SPD`):** HMJ (`ORMAWA → Staf Admin → Pembina HMJ → Kaprodi → Pembina Kemahasiswaan → Direktur`) dan ORMAWA tingkat kampus (`ORMAWA → Staf Admin → Pembina Kemahasiswaan → Direktur`), dengan aturan tahap dinamis per kategori.
  2. **Pengiriman Langsung (`SUD` antar ORMAWA & ke Pembina/Kaprodi):** Terkirim langsung tanpa berjenjang, nomor surat & arsip otomatis terbentuk, memicu notifikasi `Undangan Masuk`, dan berstatus `Diterima` pada akun penerima.
  3. **Persetujuan Tunggal Staf Admin (`SUD` ke Pimpinan Kampus):** Cukup 1 tahap verifikasi oleh Staf Admin.
- **Validasi Bentrok Ruangan & Stok Fasilitas:** Pengecekan otomatis irisan jadwal pada 13 ruangan/*workshop* dan sisa stok fasilitas sebelum pengajuan disimpan.
- **Pelacakan Status (*Tracking*) & Privasi Akses:** Kode lacak otomatis mengikuti awalan kode ORMAWA pengaju (`KODE-YYYY-XXXX`), dilengkapi *horizontal stepper*, *vertical timeline*, dan pembatasan akses per organisasi/unit saat pengguna *login*.
- **Arsip Digital, Cetak PDF Resmi, & Laporan:** Pengelolaan arsip untuk surat yang dibuat maupun diterima, ekspor dokumen PDF surat resmi, serta laporan rekapitulasi PDF dan CSV.

---

## Teknologi
- **Framework:** Laravel 12 (PHP 8.2+)
- **Database:** MySQL (`digitalpersuratanpei` — 11 tabel Bahasa Indonesia tanpa garis bawah `_`)
- **Antarmuka:** Blade + Bootstrap 5 (Materio) + Vite
- **PDF Generator:** `barryvdh/laravel-dompdf`
- **Local Server:** XAMPP

---

## Cara Instalasi & Menjalankan (Dari Clone GitHub)

1. *Clone* repository dan masuk ke folder proyek:
   ```bash
   git clone <url-repository-github>
   cd simpersuratan-ormawa-pei
   ```
2. Instal dependensi PHP & frontend:
   ```bash
   composer install
   npm install
   npm run build
   ```
3. Salin konfigurasi environment dan buat *app key*:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Buat database MySQL bernama **`digitalpersuratanpei`** di phpMyAdmin/MySQL, sesuaikan `DB_*` di `.env`, lalu jalankan migrasi & *seeder*:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
5. Jalankan server lokal:
   ```bash
   php artisan serve --no-reload
   ```
6. Buka browser ke **http://127.0.0.1:8000**.

---

## Daftar Akun Demo (Password Semua Akun: `password123`)

| Peran | Email | Keterangan |
| :--- | :--- | :--- |
| **Staf Admin** | `admin@pei.ac.id` | Verifikasi awal, undangan pimpinan, data master & laporan |
| **Direktur PEI** | `direktur@pei.ac.id` | Pengesahan akhir (*final approval*) pimpinan |
| **Pembina Kemahasiswaan** | `pembina@pei.ac.id` | Pemeriksaan & persetujuan kemahasiswaan tingkat kampus |
| **Pembina HMJ** | `pembina.hmtrpl@pei.ac.id` / `pembina.hmm@pei.ac.id` / `pembina.hme@pei.ac.id` / `pembina.himanikatron@pei.ac.id` | Pemeriksaan & persetujuan surat himpunan binaannya |
| **Kaprodi** | `kaprodi.trpl@pei.ac.id` / `kaprodi.tl@pei.ac.id` / `kaprodi.trm@pei.ac.id` / `kaprodi.trmk@pei.ac.id` | Pemeriksaan & persetujuan surat HMJ pada program studinya |
| **ORMAWA** | `hmtrpl@pei.ac.id` / `bem@pei.ac.id` / `hmm@pei.ac.id` / `hme@pei.ac.id` / `himanikatron@pei.ac.id` | Pengajuan surat, cek ruangan, revisi, *tracking*, dan arsip |

---

## Struktur Basis Data (`digitalpersuratanpei` — 11 Tabel)

1. `prodi` — `id`, `kode`, `nama`, `dibuatPada`, `diubahPada`
2. `ormawa` — `id`, `kode`, `nama`, `jenis`, `idProdi`, `deskripsi`, `aktif`, `dibuatPada`, `diubahPada`
3. `pengguna` — `id`, `nama`, `email`, `emailTerverifikasiPada`, `nimNidn`, `telepon`, `peran`, `idOrmawa`, `idProdi`, `aktif`, `kataSandi`, `tokenIngat`, `dibuatPada`, `diubahPada`
4. `kategorisurat` — `id`, `kode`, `nama`, `slug`, `deskripsi`, `butuhRuangan`, `butuhFasilitas`, `butuhDana`, `butuhProposal`, `butuhKaprodi`, `butuhPembina`, `butuhDirektur`, `aktif`, `dibuatPada`, `diubahPada`
5. `fasilitas` — `id`, `kode`, `nama`, `jenis`, `lokasi`, `kapasitasJumlah`, `kondisi`, `deskripsi`, `dibuatPada`, `diubahPada`
6. `surat` — `id`, `kodeTracking`, `nomorSurat`, `idPengguna`, `idOrmawa`, `idKategoriSurat`, `judul`, `tujuan`, `jenisTujuanUndangan`, `idOrmawaTujuan`, `idPenggunaTujuan`, `namaKegiatan`, `tanggalMulai`, `tanggalSelesai`, `jamMulai`, `jamSelesai`, `lokasiKegiatan`, `nominalDana`, `isiSurat`, `status`, `tahapSekarang`, `diajukanPada`, `disetujuiPada`, `diarsipkan`, `diarsipkanPada`, `dibuatPada`, `diubahPada`
7. `lampiransurat` — `id`, `idSurat`, `namaFile`, `jalurFile`, `jenisFile`, `ukuranFile`, `diunggahOleh`, `dibuatPada`, `diubahPada`
8. `peminjamanfasilitas` — `id`, `idSurat`, `idFasilitas`, `jumlah`, `waktuMulai`, `waktuSelesai`, `statusPeminjaman`, `catatan`, `dibuatPada`, `diubahPada`
9. `persetujuansurat` — `id`, `idSurat`, `urutanTahap`, `peranPenyetuju`, `idProdiPenyetuju`, `idOrmawaPenyetuju`, `idPenyetuju`, `status`, `catatan`, `diprosesPada`, `dibuatPada`, `diubahPada`
10. `logsurat` — `id`, `idSurat`, `idPengguna`, `aksi`, `keterangan`, `dibuatPada`
11. `notifikasi` — `id`, `idPengguna`, `idSurat`, `judul`, `pesan`, `jenis`, `dibacaPada`, `dibuatPada`, `diubahPada`
