# Data Presentasi (Demo)

Satu perintah menyegarkan database lokal menjadi **satu cerita PPLG yang utuh** untuk
demonstrasi. Data ini bukan data produksi dan hanya dibuat di environment `local`.

```bash
php artisan app:seed-presentation          # minta konfirmasi
php artisan app:seed-presentation --force  # tanpa konfirmasi
```

Perintah itu menjalankan, berurutan: `migrate:fresh --database=migrate` →
`Base/ RoleSeeder` + `PermissionSeeder` → `app:create-hubin` → `BaseSeeder` →
`DemoSeeder`. Untuk kembali ke dunia gerbang (visual gate), jalankan
`SEED_PROFILE=gates php artisan db:seed` (setelah fresh).

> `SEED_PROFILE` (default `presentation`) menentukan profil yang dipakai `php artisan
> db:seed`. Lihat `config/seeding.php`.

## Akun (password semua: `password`)

| Peran | Email | Nama |
|---|---|---|
| Hubin | `hubin@smkn1kotabekasi.sch.id` | Retno Wulandari, S.Pd. |
| Kepala Sekolah | `kepsek@smkn1kotabekasi.sch.id` | Drs. H. Ahmad Fauzi, M.Pd. |
| Kaprog PPLG | `kaprog@smkn1kotabekasi.sch.id` | Dedi Kurniawan, S.Kom. |
| Wali Kelas | `walas@smkn1kotabekasi.sch.id` | Siti Aminah, S.Kom. |
| Guru Pembimbing | `guru@smkn1kotabekasi.sch.id` | Sri Handayani, S.T. |
| Guru Pembimbing | `guru.kedua@smkn1kotabekasi.sch.id` | Agus Setiawan, S.Kom. |

Email siswa memakai nama, mis. `nadia-pramesti@smkn1kotabekasi.sch.id`. Halaman masuk
ada di `/masuk`.

## Cerita per siswa (jurusan PPLG)

| Siswa | Status | Layar yang menyala |
|---|---|---|
| Nadia Pramesti | `draft` | Siswa → Pengajuan (tombol kirim) + usulan perusahaan baru |
| Rizky Ardiansyah | `menunggu_verifikasi_kaprog` | Kaprog → Pengajuan (verifikasi) |
| Salsabila Putri | `menunggu_ttd_walas` | Walas → Gate TTD |
| Bagas Saputra | `ditolak_kaprog` (+ catatan) | Riwayat pengajuan & notifikasi |
| Cinta Ramadhani | `dibatalkan` | Riwayat pengajuan |
| Dimas Nugroho | `surat_pengantar_terbit` | Siswa → Dokumen Saya (unduh surat pengantar) |
| Intan Maharani | `menunggu_balasan_perusahaan` | Kaprog → Penerimaan |
| Fajar Ramadhan | `menunggu_balasan_perusahaan` + surat balasan | Kaprog → Penerimaan (terima, **kuota penuh** — demo override) |
| Ayu Lestari | `sedang_pkl`, terplot + surat tugas | Plotting, Surat Tugas, Bimbingan (ada umpan balik) |
| Gilang Pratama | `sedang_pkl`, terplot | Bimbingan (ada umpan balik) |
| Kirana Dewi | laporan di **langkah 2 (Kaprog)** | Kaprog → Laporan (verifikasi) |
| Larasati Nuraini | laporan `menunggu_unggah` | Siswa → Laporan |
| Hendra Pratama | laporan di **langkah 3 (pembimbing industri)** | Portal eksternal / TTD laporan |
| Rangga Wijaya | laporan legit, sidang **Sesi (2 siswa)** | Sidang → Jadwal |
| Zahra Amelia | laporan legit, sidang Sesi (2 siswa) | Sidang → Jadwal |
| Yusuf Maulana | laporan legit, sidang **bentrok** | Sidang → Jadwal (penanda "Bentrok") |
| Bima Kurniawan | nilai akhir **dirilis** + surat keterangan | Sidang → Nilai, Siswa → Nilai, Dokumen Saya |
| Dewi Anggraini | `withdrawn` | Riwayat pengajuan |
| Farhan Maulana | akun baru diimpor, **menunggu aktivasi** | Hubin → Akun → Siswa (kirim undangan aktivasi) |
Perusahaan: PT Sinar Digital Nusantara (kuota 5, penuh), PT Cakrawala Teknologi,
CV Kreasi Pixel, PT Andalan Sistem Informasi. Penguji: Ratna Kusuma, M.Kom. dan
Hendra Gunawan, S.T.

## Yang sengaja disiapkan untuk demo

- **Sesi massal "Buat jadwal"** — tombol di Sidang → Jadwal membuat satu sesi berisi
  beberapa siswa (tanggal, jam, ruang, penguji sama).
- **Bentrok sidang** — Hari 2 Sesi 2 (Ruang Sidang 2) bentrok dengan Sesi 1 karena
  penguji dan waktu tumpang tindih; daftar menampilkan penanda **Bentrok**.
- **Kuota perusahaan** — menerima Fajar di PT Sinar Digital memicu dialog override
  kuota (5/5 terpakai).
- **Alur 5-TTD lengkap** — Rangga, Zahra, Yusuf, dan Bima sudah legit; Kirana di
  langkah 2, Hendra di langkah 3 (portal eksternal).
- **Nilai & surat keterangan** — Bima sudah difinalkan (87,50, lulus) dan dirilis,
  dengan surat keterangan PKL yang bisa diunduh.
- **Akun baru hasil impor** — Farhan Maulana (`farhan-maulana@smkn1kotabekasi.sch.id`)
  belum punya password dan belum terverifikasi email, tanpa data PKL apa pun. Muncul di
  Hubin → Akun → Siswa sebagai "Aktif / Menunggu aktivasi"; login ditolak sampai aktivasi
  lewat tautan email selesai.

## Data yang dibangun

- **Akun** (`PresentationAccountSeeder`): Hubin, Kepsek (+ profil/NIP), Kaprog PPLG,
  Walas, 2 Guru Pembimbing (+ profil), 18 siswa.
- **Master** (`PresentationMasterSeeder`): kelas XII PPLG 1/2, 4 perusahaan + periode
  (kuota), pembimbing & kepala industri + kontak perusahaan, 2 penguji, formulir
  penilaian industri + sidang, skema penilaian terbit (50/50, ambang 75), format nomor
  surat keterangan, scan TTD Kepsek, dan tautan portal eksternal (penilaian industri +
  TTD laporan).
- **Perjalanan** (`PresentationJourneySeeder`): pengajuan di semua status, 1 surat
  pengantar asli (2 siswa satu perusahaan), surat balasan, plotting + surat tugas +
  surat visitasi, bimbingan berumpan balik, 1 usulan perusahaan.
- **Penilaian** (`PresentationAssessmentSeeder`): laporan di tiap langkah 5-TTD + legit,
  jadwal sidang (sesi + bentrok), nilai industri sebagian, nilai akhir Bima dirilis,
  surat keterangan PKL, dan penguncian formulir.

Semua surat/PDF diterbitkan lewat Action yang asli, jadi berkasnya benar-benar ada dan
dapat diunduh saat presentasi. Seeder bersifat idempotent (aman dijalankan ulang tanpa
`migrate:fresh`).
