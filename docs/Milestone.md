# Milestone: SIM PKL SMKN 1 Kota Bekasi

**Acuan**: `PRD.md` v6, `TRD.md` v2.0, `DESIGN.md`, `schema.sql`, serta contoh surat pengantar dan surat tugas sekolah.
**Tanggal**: 29 November 2026. **Kondisi awal**: repositori kosong.

**Cara baca**

- **Milestone** = kelompok task + goals yang selesai bersama.
- **Tasks** = apa yang _harus_ dikerjakan (blok **Harus**).
- **AC** = bagaimana goals-nya dinyatakan tercapai. ID `AC-xx` merujuk PRD/TRD; ID `Mx.y-n` adalah AC tambahan untuk pekerjaan yang tidak punya AC di PRD/TRD.

---

## 0. Aturan Eksekusi

1. **Satu pemilik per hal.** Setiap AC, Action, tabel yang diubah, halaman, komponen UI, dan template dokumen dimiliki tepat satu task (lihat §2). Task lain hanya _memakai_, tidak mengubahnya. Bila sebuah halaman bertab dikerjakan beberapa task, tiap tab adalah komponen milik satu task dan task lain tidak menyentuh berkasnya.
2. **Tidak ada test menyeluruh per task.** Task hanya menulis dan menjalankan tes terarah untuk AC miliknya (`php artisan test --group=AC-xx` atau `--filter`). `composer ci:check` **tidak** dijalankan di task.
3. **Gerbang akhir milestone** (bukan task, dikerjakan sekali di ujung milestone):
    - `composer ci:check` hijau.
    - Gunakan screen capture dari REA untuk melakukan verifikasi/test tampilan
    - Setelah keduanya lolos, naikkan `config/ac-milestones.php → current` ke milestone itu, lalu milestone berikutnya boleh dimulai.
4. **`app:ac-coverage` bersifat kumulatif.** TRD §20.2 membuat gerbang gagal bila ada AC tanpa tes, padahal modulnya belum dibangun. Karena itu `app:ac-coverage` hanya menuntut AC milik milestone ≤ `current` (peta di `config/ac-milestones.php`, dibuat di task 1.1). Pada gerbang M9 seluruh 69 AC dituntut. Ini satu-satunya penyesuaian atas isi `ci:check`; langkah lain tidak dikurangi.
5. **Seeder**: `BaseSeeder` dan `DevSeeder` (task 1.2) hanya mengorkestrasi berkas di `Base/*` dan `Dev/*`. Setiap task yang butuh data membuat seeder-nya sendiri di folder itu.
6. **Notifikasi**: infrastruktur dan `config/notifications.php` (seluruh PRD §8) milik 1.6. Task yang membuat Action memiliki _pemanggilan_ notifikasi kejadiannya dan mengujinya dengan fake.
7. **Urutan rilis linear**: M1 → M2 → M3 → M4 → M5 → M6 → M7 → M8 → M9. Prasyarat tiap milestone adalah gerbang milestone sebelumnya.

---

## 1. Data Resmi (Eksplisit)

### 1.1 Nama resmi jurusan (8)

Disimpan di `majors` oleh `Base/MajorSeeder` (task 2.1). `name` dipakai identik di semua surat dan formulir (BR-99). Contoh asli sekolah menang atas daftar ini bila berbeda (DESIGN, Dokumen Cetak).

| `code` | `name` (nama resmi)                         | Nama/singkatan lama (tidak disimpan) |
| ------ | ------------------------------------------- | ------------------------------------ |
| `TJKT` | Teknik Jaringan Komputer dan Telekomunikasi | Teknik Komputer dan Jaringan (TKJ)   |
| `PPLG` | Pengembangan Perangkat Lunak dan GIM        | Rekayasa Perangkat Lunak (RPL)       |
| `DKV`  | Desain Komunikasi Visual                    | Multimedia                           |
| `AKL`  | Akuntansi dan Keuangan Lembaga              | -                                    |
| `DPB`  | Desain dan Produksi Busana                  | Busana Butik (Busana)                |
| `TKR`  | Teknik Otomotif ⚠ OQ-6                      | Teknik Kendaraan Ringan (TKR)        |
| `TP`   | Teknik Mesin ⚠ OQ-6                         | Teknik Permesinan (TP)               |
| `TPFL` | Teknik Pengelasan dan Fabrikasi Logam       | Teknik Pengelasan                    |

Catatan: "GIM" pada PPLG ditulis huruf besar persis seperti di surat pengantar asli. Formulir penilaian yang di PRD disebut "RPL" adalah formulir jurusan `PPLG`.

### 1.2 Format dan aturan nomor surat

Disimpan di `settings` pada kunci `letter_number_format.{pengantar,tugas,keterangan}` (BR-15, BR-80) dan dapat diubah Hubin di Pengaturan.

**Token**: `{no}` = nomor urut; `{no:4}` = nomor urut diisi nol sampai 4 digit; `{sisipan}` = kosong bila tidak ada sisipan, selain itu `.` + sisipan (mis. `.a`, `.1`). Teks lain dipakai apa adanya. Format wajib memuat tepat satu `{no...}` dan boleh memuat satu `{sisipan}`; hasilnya maksimal 100 karakter.

| Jenis (`number_kind`) | Dipakai untuk                                   | Contoh asli                              | Format yang diseed                                                                             |
| --------------------- | ----------------------------------------------- | ---------------------------------------- | ---------------------------------------------------------------------------------------------- |
| `pengantar`           | Surat pengantar                                 | `421.5/0270.a/SMKN.1-CADISDIK WIL 3`     | `421.5/{no:4}{sisipan}/SMKN.1-CADISDIK WIL 3`                                                  |
| `tugas`               | Surat tugas pembimbing dan surat tugas visitasi | `0528.1/KPG.11.01/SMKN.1-CADISDIK WIL 3` | `{no:4}{sisipan}/KPG.11.01/SMKN.1-CADISDIK WIL 3`                                              |
| `keterangan`          | Surat keterangan PKL                            | **Belum ada contoh** ⚠ OQ-4              | Placeholder `BELUM-DIISI/{no:4}{sisipan}`; penerbitan ditolak sampai Hubin mengisi format asli |

**Aturan nomor urut** (berdasarkan penjelasan sekolah)

1. `0270` dan `0528` adalah **hitungan surat resmi keluar sekolah secara umum**, bukan hitungan per jenis surat. Maka ada **satu penghitung bersama** per tahun ajaran untuk ketiga jenis di atas. Surat resmi lain yang dibuat Tata Usaha di luar aplikasi juga memakai nomor dari hitungan yang sama, jadi Hubin dapat menyelaraskan penghitung (lihat task 1.5).
2. **Sisipan** (`.a`, `.1`, dst.) hanya dipakai bila Tata Usaha menyisipkannya: (a) surat mundur tanggal pada nomor yang sudah terlewat (mis. `0528.1`), (b) beberapa surat sejenis terbit bersamaan sebagai satu rangkaian dengan nomor induk sama (`0270.a`, `0270.b`, `0270.c`), (c) satu nomor dipecah menjadi beberapa surat. Tidak ada aturan baku antara huruf dan angka. Surat yang terbit normal ditulis **tanpa sisipan** (`0528`, `0270`).
3. Sisipan bernilai 1 sampai 3 karakter huruf kecil atau angka. Penerbitan otomatis (surat tugas pembimbing dan visitasi) tidak memakai sisipan; sisipan hanya dapat diatur Hubin pada penerbitan surat pengantar (task 4.2).
4. Nomor yang sama tidak boleh dipakai dua kali dalam satu tahun ajaran: unik `(academic_year_id, letter_number)`, tanpa mengubah format.
5. Hubin hanya dapat memajukan penghitung, tidak memundurkannya di bawah nomor induk tertinggi yang sudah dipakai sistem.

Contoh hasil: nomor induk 270 + sisipan `a` → `421.5/0270.a/SMKN.1-CADISDIK WIL 3`; nomor induk 528 + sisipan `1` → `0528.1/KPG.11.01/SMKN.1-CADISDIK WIL 3`; nomor induk 528 tanpa sisipan → `0528/KPG.11.01/SMKN.1-CADISDIK WIL 3`.

### 1.3 Kop surat (konstanta di kode, KT-27)

```
PEMERINTAH DAERAH PROVINSI JAWA BARAT
DINAS PENDIDIKAN
CABANG DINAS PENDIDIKAN WILAYAH III
SMK NEGERI 1 KOTA BEKASI
Jl. Bintara 8 No.2 Kec. Bekasi Barat 17134  Telp/Fax.(021)88951151/(021)8851383
Website: http://www.smkn1kotabekasi.sch.id   e-mail: info@smkn1kotabekasi.sch.id
```

Logo sekolah di kiri. Kode pos `17134` diambil dari surat pengantar; surat tugas memakai `17131` ⚠ OQ-5.

### 1.4 Isi dokumen menurut contoh asli

| Dokumen                                                                           | Bagian tetap dan kolom                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| --------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Surat pengantar                                                                   | `Nomor`, `Lamp : -`, `Perihal : Permohonan Praktik Kerja Lapangan (PKL)`, `Bekasi, {tanggal}` ("21 April 2026"), `Kepada Yth :` nama perusahaan (tebal) dan alamat. Paragraf permohonan Pendidikan Sistem Ganda. Tabel enam baris tetap: **NO, NAMA, NIS, KOMP.KEAHLIAN, KET** (KET = alamat siswa / nomor HP; baris kosong tetap tampil). `Rencana pelaksanaan pada {bulan tahun mulai} s.d {bulan tahun selesai} dengan menyesuaikan program yang ada di perusahaan Bapak/Ibu`. Penutup, blok `Kepala SMK Negeri 1 Kota Bekasi` + scan TTD/stempel + nama + pangkat (mis. "Pembina Utama Muda, IV/c") + NIP, QR. |
| Surat tugas (pembimbing; visitasi memakai tata letak sama dengan tujuan visitasi) | Judul `SURAT TUGAS`, `Nomor`, kalimat `Kepala Sekolah Menengah Kejuruan (SMK) Negeri 1 Kota Bekasi menugaskan kepada :`, identitas guru **NAMA, NIP/NIGB, Pangkat/Golongan, Jabatan**, tujuan penugasan, nama dan alamat perusahaan, `Demikian agar dilaksanakan dengan penuh tanggung jawab.`, `Bekasi,` + blok Kepala Sekolah, tabel 10 baris tetap: **Nomor, Nama Siswa Peserta Prakerin, Alamat, Kelas, Keterangan**, QR. Kolom tabel ini menggantikan "nama, NIS, kelas, jurusan" di DESIGN karena contoh asli menang. ⚠ OQ-7 (redaksi kalimat tujuan pada foto tidak terbaca utuh).                          |

Nama, pangkat, dan NIP Kepala Sekolah dibaca dari `staff_profiles`, bukan ditulis di template.

---

## 2. Peta Kepemilikan AC (69 AC, satu pemilik)

| Task | AC yang dimiliki                         |
| ---- | ---------------------------------------- |
| 1.3  | AC-11                                    |
| 1.4  | AC-09, AC-10, AC-47, AC-48, AC-49, AC-50 |
| 2.2  | AC-12, AC-72                             |
| 2.3  | AC-13                                    |
| 2.4  | AC-45                                    |
| 3.1  | AC-14, AC-18, AC-19                      |
| 3.2  | AC-05, AC-20                             |
| 4.1  | AC-15, AC-17                             |
| 4.2  | AC-16, AC-21, AC-73                      |
| 5.1  | AC-22, AC-23, AC-24, AC-70, AC-78        |
| 5.2  | AC-02, AC-25, AC-74                      |
| 5.3  | AC-03, AC-26, AC-75                      |
| 5.4  | AC-43                                    |
| 6.1  | AC-55, AC-68                             |
| 6.2  | AC-29, AC-54                             |
| 6.3  | AC-27, AC-28, AC-51, AC-81               |
| 6.4  | AC-04, AC-30, AC-31, AC-52               |
| 7.1  | AC-32, AC-76, AC-77                      |
| 7.2  | AC-33                                    |
| 7.3  | AC-08, AC-37                             |
| 7.4  | AC-06, AC-07, AC-56, AC-80               |
| 7.5  | AC-35, AC-36, AC-38, AC-39, AC-46, AC-79 |
| 8.1  | AC-57                                    |
| 8.2  | AC-40, AC-53                             |
| 8.3  | AC-41, AC-59                             |
| 8.4  | AC-44                                    |
| 8.5  | AC-82, AC-83                             |

Task yang tidak tercantum (1.1, 1.2, 1.5, 1.6, 3.3, 4.3, 9.x) memakai AC `Mx.y-n`.

---

## M1: Fondasi, Akun, dan Kerangka Aplikasi

**Goals**: aplikasi kosong berjalan dengan seluruh skema database, login aman, peran aktif, layanan inti (audit, berkas, pengaturan, hari kerja), kerangka UI per peran, dan infrastruktur notifikasi. Setelah M1 tidak ada task lain yang perlu membuat migrasi, layout, atau layanan inti.

### Task 1.1: Scaffold dan gerbang kualitas

**Harus**

- Pasang Laravel 13 starter kit React (Inertia, Fortify, Wayfinder, Vite, Pest), PHP 8.4, MySQL 8.4, locale `id`, zona `Asia/Jakarta`, sesi MySQL `+07:00`.
- Pasang paket TRD §4 yang dibutuhkan sejak awal: `spatie/laravel-permission`, `maatwebsite/excel`, `barryvdh/laravel-dompdf`, `endroid/qr-code`, `laravel-lang/lang`. (Pulse dan `spatie/laravel-backup` dipasang di 9.2 dan 9.3.)
- Buat struktur folder TRD §5, `.env.example`, `pint.json`, `phpstan.neon`, `vp check` (lint + format, pengganti ESLint + Prettier, lihat TRD §20.5), `tsc`.
- Buat script `composer ci:check` sesuai TRD §20.5 dan workflow GitHub Actions (layanan MySQL).
- Buat `app:ac-coverage` + `config/ac-milestones.php` berisi peta §2 dan penanda `current`.
- Buat tes arsitektur dasar (Pest `arch`): setter status hanya di `Actions\Application`, `DB::raw` dibatasi.
- Salin dokumen ke `docs/` dan aset sekolah ke `docs/school-assets/`.
  **AC**
- M1.1-1: `composer ci:check` berjalan sampai selesai pada repositori baru dan gagal bila satu langkah sengaja dirusak.
- M1.1-2: `app:ac-coverage` gagal untuk AC milestone ≤ `current` tanpa tes dan lulus untuk AC milestone di atasnya.

### Task 1.2: Skema database, enum, model, orkestrasi seeder

**Harus**

- Migrasi 42 tabel domain dari `schema.sql`, dikelompokkan per modul, termasuk kolom generated dan constraint unik TRD §6.2.
- Pembeda dari `schema.sql` (catat semuanya di TRD §6.4, sesuai jawaban sekolah §1.2): (1) `letter_number_sequences` menjadi **satu penghitung per tahun ajaran** untuk semua jenis surat, bukan per `number_kind`; (2) `letters.sequence_suffix` VARCHAR(3) NOT NULL DEFAULT '' ditambahkan; (3) unik nomor surat menjadi `(academic_year_id, letter_number)`, menggantikan `uq_letters_number` dan `uq_letters_number_sequence`.
- Semua `Enums` (TRD §5), model beserta relasi dan `$fillable`, factory untuk semua model.
- `ApplicationStatus::inactiveValues()` dan kolom generated `applications.active_academic_year_id` identik.
- `BaseSeeder` dan `DevSeeder` (hanya `local`) sebagai orkestrator kosong.
- Dua koneksi MySQL (`sim_app`, `sim_migrate`) dan `Model::shouldBeStrict()` di luar produksi.
  **AC**
- M1.2-1: `migrate:fresh` sukses dan jumlah tabel domain = 42.
- M1.2-2: tes memastikan daftar status aktif di kolom generated sama dengan `inactiveValues()`.
- M1.2-3: dua pengajuan aktif milik siswa dan tahun ajaran yang sama ditolak constraint database.
- M1.2-4: dua surat dengan `letter_number` sama pada tahun ajaran sama ditolak constraint; nomor yang sama pada tahun ajaran berbeda diterima.

### Task 1.3: Peran, peran aktif, otorisasi

**Harus**

- Enum `Role` (6 peran), `config/permissions.php` (peta peran → permission sesuai PRD §3), seeder peran dan permission.
- Middleware `ActiveRole`, `Gate::before`, pengalihan peran dengan muat ulang penuh, scope `visibleTo($user, $role)` (kerangka; kolom cakupan dari `academic_staff_assignments`, `supervisor_assignments`, kepemilikan siswa), pola Policy.
- Tes berbasis data yang membandingkan `config/permissions.php` dengan matriks PRD §3.
  **AC**
- AC-11.
- M1.3-1: peta permission identik dengan matriks PRD §3 (✓ dan ✓*).
- M1.3-2: peran dicabut di tengah sesi → aksi peran itu langsung 403 tanpa login ulang (BR-66).

### Task 1.4: Autentikasi dan sesi

**Harus**

- Fortify kustom: domain `@smkn1kotabekasi.sch.id`, galat dan waktu respons seragam, kebijakan password (min. 10, huruf besar, kecil, angka), rate limit login dan tautan.
- Broker password `activation` (24 jam) dan `users` (30 menit), tautan sekali pakai, driver email `log` di `local`.
- Sesi `database`, `SESSION_LIFETIME=60`, `session.expiresAt`, `POST /sesi/perpanjang`, `SessionRevoker`, keluar perangkat ini dan semua perangkat, `encryptHistory`, `NoStoreHistory`.
- Listener pencabutan sesi (password diganti, akun nonaktif, reset), perintah `app:create-hubin`.
- `SecurityHeaders` (CSP mode `report-only`), halaman galat 401/403/404/409/419/422/429/500/503.
- Halaman login, atur password, lupa password, profil.
  **AC**
- AC-09, AC-10, AC-47, AC-48, AC-49, AC-50.
- M1.4-1: `app:create-hubin` membuat akun Hubin dan satu baris audit dengan pelaku `console`.
- M1.4-2: di luar `local`, tautan atur password tidak ditulis ke log.

### Task 1.5: Layanan inti dan halaman Pengaturan

**Harus**

- `AuditLogger` (dalam transaksi aksi, append-only), `BusinessDays` (Senin-Jumat), `FileStore`, `FileValidator`, `FileStreamer` (disk privat, stream lewat aplikasi, `nosniff`, `inline` untuk PDF, `attachment` untuk Word), `SettingsRepository`.
- `Base/SettingSeeder`: seluruh kunci BR-80 dengan nilai awal (stuck_days 10, quota_default 6, link 7 hari, OTP 5 menit/3 percobaan, sesi eksternal 24 jam, slot sidang, visit_validity_days 7, tiga format nomor dari §1.2, `retention_enabled=false`).
- Halaman Hubin **Pengaturan**: `UpdateSettings` (audit) dan **unggah scan TTD Kepsek beserta pratinjau** (hanya penyimpanan; penegakan penolakan terbit milik 4.2).
- Di Pengaturan yang sama: isian **Nomor surat berikutnya** (tahun ajaran berjalan) lewat Action `SetLetterCounter`: hanya boleh memajukan penghitung bersama, menampilkan nomor induk terakhir yang dipakai, dan masuk audit. Ini cara Hubin menyelaraskan penghitung dengan buku agenda surat sekolah.
  **AC**
- M1.5-1: pengguna MySQL aplikasi tidak dapat `UPDATE`/`DELETE` pada `audit_logs`.
- M1.5-2: `BusinessDays` benar untuk akhir pekan dan pergantian bulan/tahun.
- M1.5-3: berkas hanya terunduh lewat controller berpolicy; URL langsung ke disk tidak ada.
- M1.5-4: ubah pengaturan tersimpan, berlaku ke depan, dan tercatat di audit; format nomor tanpa token `{no}` atau dengan lebih dari satu `{sisipan}` ditolak.
- M1.5-5: `SetLetterCounter` menolak nilai di bawah nomor induk tertinggi yang sudah dipakai dan menerima nilai yang lebih tinggi; keduanya tercatat di audit.

### Task 1.6: Kerangka UI dan infrastruktur notifikasi

**Harus**

- Token DESIGN → `resources/css/app.css`; shadcn/ui komponen yang disetujui; font Inter; `copy/` istilah baku.
- Layout `InternalLayout`, `PublicLayout`, `ExternalLayout`; `sidebar-01` (burger di bawah 1024px), `BottomNav` (Siswa), `RoleSwitcher`, `AvatarMenu`, `StatusBadge`, `StatusBanner`, `ListSearch`, `ConfirmSummary`, `BulkResult`, `BulkActionBar`.
- Menu per peran (DESIGN, Navigasi). Halaman dashboard tiap peran hanya `Empty`; **isi dashboard milik 8.3**.
- `NotifyEvent` + `config/notifications.php` untuk seluruh tabel PRD §8, panel notifikasi, halaman notifikasi, badge sebagai properti Inertia lazy, antrean `critical`/`default`/`mail`, `Mail::alwaysTo` (non-produksi).
  **AC**
- M1.6-1: tes data-driven membuktikan `config/notifications.php` = tabel PRD §8 (kejadian, penerima, kanal).
- M1.6-2: email di `local` hanya mendarat di `MAIL_DEV_RECIPIENT` dengan prefiks `[to: ...]`; aplikasi menolak boot di `production` bila variabel itu terisi.
- M1.6-3: menu tiap peran tampil sesuai DESIGN pada 360px dan 1280px; bar bawah hanya untuk Siswa.

### Gerbang M1

- `composer ci:check` hijau.
- Gunakan screen capture dari REA untuk melakukan verifikasi/test tampilan
- Layar yang dicek: login, atur password, lupa password, halaman galat, kerangka menu tiap peran (360px dan desktop), profil, Pengaturan (termasuk unggah scan), panel notifikasi, modal peringatan sesi.

---

## M2: Master Data, Akun, Tahun Ajaran, Landing

**Goals**: seluruh data dasar sekolah (8 jurusan, kelas, periode, staf, siswa, perusahaan, signer, penguji) bisa dikelola Hubin, dan pengunjung publik melihat landing dan FAQ. Setelah M2 siswa dan staf sudah bisa login dengan peran dan cakupan yang benar.

### Task 2.1: Master akademik

**Harus**

- `Base/MajorSeeder` dengan 8 jurusan §1.1. CRUD jurusan, kelas, Tahun Ajaran/periode (rentang tanggal rencana, `is_locked`, `is_current`), profil staf (`nip`, `rank_title`).
- `AssignStaff`: penugasan Walas per kelas, Kaprog dan guru per jurusan, sinkron peran Spatie dalam satu transaksi, audit (BR-81).
- `LockPeriod`; periode dengan data terkait tidak dapat dihapus (BR-60, FK RESTRICT).
- Layar: Master Data tab **Akademik**; Tahun Ajaran tab **Tahun Ajaran**. (Tab **Impor** milik 2.2.)
  **AC**
- M2.1-1: setelah seeder, `majors` berisi tepat 8 baris dengan `name` persis §1.1.
- M2.1-2: menetapkan Walas/Kaprog/guru memberi peran Spatie; mencabutnya mencabut peran; keduanya masuk audit.
- M2.1-3: periode yang sudah punya data tidak dapat dihapus; periode dapat dikunci dan dibuka.

### Task 2.2: Akun dan impor siswa

**Harus**

- CRUD akun Siswa dan Guru & Staf, `CreateUser`, `SendAccountInvitation` (kirim ulang), `DeactivateUser`, `ImportStaff`.
- `ImportStudents` (upsert NIS, per chunk, `WithValidation`, `SkipsOnFailure`, job `default`, laporan baris gagal di `imports`), `SendInvitationBatch` lewat antrean `mail` ber-rate-limit.
- Data identitas siswa: NISN, nomor absen per tahun, alamat, nomor HP.
- Layar: Akun (2 tab), Tahun Ajaran tab **Impor**.
  **AC**
- AC-12, AC-72.
- M2.2-1: impor ulang dengan kelas baru memperbarui `student_enrollments` tanpa menggandakan `users`/`students`.
- M2.2-2: akun nonaktif ditolak login dan seluruh sesinya berakhir.

### Task 2.3: Perusahaan, signer industri, penguji, kuota

**Harus**

- `SaveCompany` (kolom ternormalisasi, unik email/website/telepon, peringatan nama/alamat mirip), `MergeCompanies` (audit), impor perusahaan.
- `SaveSigner` dan `VerifySigner` (individu dengan email aktif, bukan jabatan generik; BR-07), `SaveExaminer` (BR-75).
- `SetCompanyQuota` dan `CompanyPeriod::effectiveQuota()` (override Hubin atau `quota_default`).
- Layar: Master Data tab **Perusahaan** (resolver duplikat berdampingan), **Signer Industri**, **Penguji**.
  **AC**
- AC-13.
- M2.3-1: merge perusahaan memindahkan relasi dan menulis audit.
- M2.3-2: signer berjabatan generik atau tanpa email ditolak.
- M2.3-3: `effectiveQuota()` mengembalikan override bila ada, selain itu default.

### Task 2.4: Landing dan FAQ

**Harus**

- Landing (hero, peta alur dengan animasi scroll, kartu manfaat, FAQ pilihan, kontak Hubin) dengan GSAP dan Lenis dimuat malas, hanya halaman publik.
- FAQ publik: pencarian, `accordion`, 7-10 item per halaman, hanya yang dipublikasikan; Hubin CRUD FAQ (Markdown di-render server tanpa HTML mentah).
  **AC**
- AC-45.
- M2.4-1: FAQ berisi HTML/skrip mentah tampil ter-escape/tersanitasi.
- M2.4-2: `prefers-reduced-motion` mematikan Lenis dan GSAP.

### Gerbang M2

- `composer ci:check` hijau.
- Gunakan screen capture dari REA untuk melakukan verifikasi/test tampilan
- Layar yang dicek: Master Data (4 tab, termasuk resolver duplikat), Akun (2 tab), Tahun Ajaran (2 tab, laporan baris gagal), landing, FAQ.

---

## M3: Pengajuan, Verifikasi, dan Gate Wali Kelas

**Goals**: siswa dapat mengajukan PKL dan pengajuan berjalan sampai lolos gate Wali Kelas dan masuk kelompok surat pengantar. Setelah M3 tidak ada lagi aturan pengajuan yang dibangun di milestone lain.

### Task 3.1: Pengajuan siswa

**Harus**

- Action `SubmitApplication`, `CancelApplication`, `ReviseApplication`; BR-01 (satu pengajuan aktif), BR-60 (periode terkunci), BR-06 bagian pembatalan siswa, `application_histories` (BR-85).
- Endpoint JSON pencarian perusahaan (KT-04), `CompanyResource` dengan penyamaran kontak CP (BR-08), peringatan nama mirip.
- Layar siswa **Pengajuan**: daftar, form (`popover`+`command`), detail dengan linimasa, catatan penolakan, tombol batalkan, serta slot `aksi-surat` yang diisi 5.1. (Tombol "Saya sudah menyerahkan surat" dan unggah balasan milik 5.1.)
  **AC**
- AC-14, AC-18, AC-19.
- M3.1-1: kirim ganda (dua klik) menghasilkan satu pengajuan dan satu notifikasi; permintaan kedua 409.

### Task 3.2: Verifikasi Kaprog dan gate Wali Kelas

**Harus**

- Action `ApproveByKaprog`, `RejectByKaprog`, `ApproveByWalas`, `RejectByWalas` (catatan ≥ 10 karakter, BR-04), `SignerUniquenessGuard` (BR-28, pengecualian Hubin beralasan masuk audit).
- Layar Kaprog **Pengajuan tab Verifikasi** (kartu dengan `QuotaIndicator` "Terisi dari N"), Walas **Gate TTD** (satuan/massal, dialog tolak).
- Notifikasi: pengajuan disubmit, disetujui, ditolak.
  **AC**
- AC-05, AC-20.
- M3.2-1: Kaprog dan Walas hanya melihat pengajuan dalam cakupan jurusan/kelas masing-masing.
- M3.2-2: histori catatan penolakan tetap terbaca setelah siswa merevisi.

### Task 3.3: Kelompok surat pengantar (logika saja)

**Harus**

- Di dalam `ApproveByWalas`: kunci baris `company_periods`, masukkan siswa ke kelompok terbuka perusahaan-periode, buat kelompok baru bila kosong atau sudah 6 anggota, tutup kelompok yang sudah punya `letter_id`, keluarkan siswa yang dibatalkan sebelum surat terbit (BR-14, TRD §9.1).
- Tidak ada penerbitan surat, nomor, atau layar di task ini (milik 4.2).
  **AC**
- M3.3-1: tujuh siswa lolos gate pada perusahaan dan periode sama membentuk dua kelompok terbuka (6 dan 1).
- M3.3-2: tes konkurensi: dua siswa lolos gate bersamaan saat kelompok berisi 5 → satu masuk kelompok itu, satu membentuk kelompok baru.
- M3.3-3: siswa yang dibatalkan sebelum surat terbit hilang dari kelompoknya.

### Gerbang M3

- `composer ci:check` hijau.
- Gunakan screen capture dari REA untuk melakukan verifikasi/test tampilan
- Layar yang dicek: Pengajuan siswa (daftar, form, modal nama mirip, detail, kontak disamarkan), Verifikasi Kaprog (indikator kuota), Gate Walas (dialog tolak, hitung karakter).

---

## M4: Mesin Surat dan Surat Pengantar

**Goals**: Hubin dapat menerbitkan surat pengantar bernomor, ber-QR, dan berkop sesuai contoh asli; siswa mengunduhnya; publik dapat memverifikasi QR. Mesin surat di sini dipakai ulang oleh milestone berikutnya tanpa diubah.

### Task 4.1: Mesin surat, nomor, QR, verifikasi publik

**Harus**

- `LetterNumberFormatter` (token `{no}`, `{no:4}`, `{sisipan}`, format §1.2), `LetterNumberAllocator` (`SELECT … FOR UPDATE` pada penghitung bersama per tahun ajaran, satu transaksi dengan pembuatan surat dan PDF, reset per tahun ajaran; menerima nomor induk dan sisipan eksplisit dari pemanggil, bila kosong memakai nomor berikutnya tanpa sisipan; nomor induk eksplisit yang lebih besar memajukan penghitung).
- `LetterRenderer` (dompdf, Liberation Serif, A4 potret, hitam-putih, "Halaman X dari Y"), partial `_kop` sesuai §1.3, `QrGenerator`, token verifikasi (hash saja disimpan).
- Halaman publik `/verifikasi/{token}`: nomor, status (berlaku, digantikan, dicabut), tanggal terbit; pesan netral untuk token tidak valid; rate limit 60/menit/IP.
- Template lain **tidak** dibuat di sini (tiap template milik task yang menerbitkannya).
  **AC**
- AC-15, AC-17.
- M4.1-1: format `pengantar` dengan nomor induk 270 dan sisipan `a` menghasilkan `421.5/0270.a/SMKN.1-CADISDIK WIL 3`; format `tugas` dengan 528 dan sisipan `1` menghasilkan `0528.1/KPG.11.01/SMKN.1-CADISDIK WIL 3`; tanpa sisipan menghasilkan `0528/KPG.11.01/SMKN.1-CADISDIK WIL 3`.
- M4.1-4: surat pengantar, tugas, dan keterangan pada tahun ajaran sama mengambil nomor dari penghitung yang sama (tiga penerbitan berturut-turut menghasilkan nomor induk berurutan).
- M4.1-2: kegagalan pembuatan PDF me-rollback transaksi dan tidak ada nomor terpakai.
- M4.1-3: penghitung mulai dari 1 lagi pada tahun ajaran baru tanpa tabrakan unik.

### Task 4.2: Penerbitan surat pengantar

**Harus**

- `IssueIntroductionLetter` (per kelompok maksimal 6 siswa; dialog penerbitan menampilkan **Nomor urut** dan **Sisipan (opsional)** terisi usulan dari penghitung dan dapat diubah Hubin untuk surat mundur tanggal; nomor yang sudah dipakai ditolak 422; perubahan dari usulan masuk audit; fitur **Terbitkan serangkaian** menerbitkan beberapa kelompok terpilih dengan nomor induk sama dan sisipan `a`, `b`, `c` berurutan; transisi `menunggu_surat_pengantar` → `surat_pengantar_terbit`; notifikasi siswa), `CancelAndReissueLetter` (surat lama "digantikan", nomor baru, alasan tercatat), siswa susulan membentuk kelompok dan surat baru.
- Penegakan BR-17: tanpa scan TTD Kepsek, penerbitan ditolak 422 sebelum nomor diambil.
- Template `surat-pengantar.blade.php` sesuai §1.4.
- Layar Hubin **Persuratan tab Surat Pengantar** (daftar kelompok siap terbit, banner scan belum ada, pembatalan dan terbit ulang). Tab **Surat Keterangan** milik 8.1.
  **AC**
- AC-16, AC-21, AC-73.
- M4.2-1: PDF memuat nomor, tabel 6 baris tetap (baris kosong tetap tampil), KET berisi alamat dan nomor HP, nama jurusan resmi, rencana pelaksanaan dari periode, scan TTD Kepsek, dan QR.
- M4.2-2: nama, pangkat, dan NIP Kepala Sekolah di surat berasal dari `staff_profiles`.
- M4.2-3: pembatalan menjadikan surat lama berstatus "digantikan" dan halaman verifikasi menampilkan status itu.
- M4.2-4: penerbitan serangkaian untuk tiga kelompok menghasilkan `…/0270.a/…`, `…/0270.b/…`, `…/0270.c/…` dan penghitung maju satu nomor.
- M4.2-5: nomor induk manual yang sudah dipakai ditolak 422 tanpa nomor terpakai; nomor induk manual yang lebih rendah dengan sisipan baru (mis. `0528.1`) diterima.

### Task 4.3: Dokumen Saya (siswa)

**Harus**

- Halaman siswa **Dokumen Saya**: daftar `item` dari tiga sumber (surat pengantar, lembar pengesahan, surat keterangan), nomor, tanggal terbit, unduh, surat "digantikan" abu-abu dengan penggantinya di atas.
- Sumber lembar pengesahan dan surat keterangan cukup dibaca dari tabel; pembuatan dokumennya milik 6.2 dan 8.1.
  **AC**
- M4.3-1: siswa hanya melihat dokumen miliknya sendiri (objek siswa lain 404).
- M4.3-2: surat pengantar yang sudah terbit langsung dapat diunduh dalam PDF.

### Gerbang M4

- `composer ci:check` hijau.
- Gunakan screen capture dari REA untuk melakukan verifikasi/test tampilan
- Layar yang dicek: Persuratan Hubin (banner scan, daftar kelompok, dialog batalkan), Dokumen Saya (surat berlaku dan digantikan), halaman verifikasi QR (valid dan tidak valid), PDF surat pengantar di penampil (bandingkan dengan contoh asli).

---

## M5: Penerimaan, Plotting, Bimbingan, Visitasi

**Goals**: dari surat pengantar terbit sampai siswa sedang PKL dengan guru pembimbing, surat tugas, bimbingan 4 interaksi, dan visitasi. Setelah M5 siswa siap menandai Bagian Akhir.

### Task 5.1: Penerimaan dan penutupan pengajuan

**Harus**

- Action `MarkLetterDelivered`, `UploadCompanyReply` (hanya pada `menunggu_balasan_perusahaan`; bukan transisi), `AcceptApplication` (kuota lunak, `override_reason`, syarat surat balasan), `RejectByCompany`, `MarkNoReply`, `MarkWithdrawn` (alasan wajib; status `withdrawn`, penugasan guru berakhir, bimbingan diarsipkan; ditolak bila nilai akhir sudah dirilis).
- Tanggal PKL per siswa disalin dari periode dan dapat diubah Kaprog (BR-18).
- Layar siswa: tombol "Saya sudah menyerahkan surat ke perusahaan" dan unggah surat balasan (di detail Pengajuan milik 3.1 lewat slot `aksi-surat` yang disediakan 3.1); Kaprog **Pengajuan tab Penerimaan**.
- Notifikasi: balasan diunggah, diterima/ditolak/tidak ada balasan, mundur.
  **AC**
- AC-22, AC-23, AC-24, AC-70, AC-78.
- M5.1-1: tes konkurensi: dua penerimaan atas pengajuan yang sama → satu berhasil, satu 409.
- M5.1-2: tombol "Terima" nonaktif dengan alasan tertulis sampai balasan ada; aksi tidak ada balasan dan ditolak tetap tersedia.

### Task 5.2: Plotting guru dan surat tugas pembimbing

**Harus**

- `AssignSupervisor`, `ReplaceSupervisor` (histori dan hitungan interaksi ikut pindah), usulan guru untuk susulan, indikator beban; kuota perusahaan (default 6) membatasi jumlah siswa, tanpa batas per guru, di bawah kunci `company_periods`.
- Setiap perubahan daftar menerbitkan ulang surat tugas (lama "digantikan") dalam transaksi yang sama.
- Template `surat-tugas-pembimbing.blade.php` sesuai §1.4 (tabel Nomor, Nama Siswa Peserta Prakerin, Alamat, Kelas, Keterangan; 10 baris tetap) dan partial dasar `_surat-tugas` yang dipakai ulang 5.4.
- Layar Kaprog **Plotting** (2 tab) dan **Surat Tugas** (daftar surat tugas pembimbing; form visitasi milik 5.4), guru **Surat Tugas tab Pembimbing**.
  **AC**
- AC-02, AC-25, AC-74.
- M5.2-1: tes konkurensi: dua plotting bersamaan saat guru memegang 9 siswa di perusahaan yang sama → satu berhasil, satu ditolak.
- M5.2-2: nomor surat tugas memakai format `tugas` §1.2 dari penghitung bersama, tanpa sisipan.

### Task 5.3: Bimbingan

**Harus**

- `UploadGuidance` (hanya `sedang_pkl`; pdf/doc/docx ≤ 10 MB), `GiveFeedback`, `MarkFinalPart` (≥ 4 interaksi berbalas), pengingat pasif tidak dibuat di sini (milik 8.2).
- Layar siswa **Bimbingan** (penghitung, riwayat, unggah, tandai Bagian Akhir), guru **Bimbingan** (daftar, detail, PDF inline, Word unduh asli, feedback). Detail guru menyediakan slot `aksi-lanjutan` yang diisi 6.2 untuk "ACC Laporan Final".
  **AC**
- AC-03, AC-26, AC-75.
- M5.3-1: bimbingan siswa mundur tidak dapat diunggah dan data lamanya tampil sebagai arsip.

### Task 5.4: Surat tugas visitasi

**Harus**

- `IssueVisitationLetter` (Kaprog; guru dan perusahaan harus dalam bimbingan guru itu; masa berlaku default 7 hari sampai 23.59 WIB; nomor jenis `tugas`), `UploadVisitationDocument` (gambar ≤ 5 MB, hanya saat berlaku).
- Template `surat-tugas-visitasi.blade.php` memakai partial 5.2 dengan tujuan visitasi.
- Layar: Kaprog Surat Tugas (form visitasi), guru Surat Tugas tab **Visitasi** (sisa waktu, unggah dokumentasi).
  **AC**
- AC-43.
- M5.4-1: kedaluwarsa dinilai saat dibaca, bukan oleh scheduler.

### Gerbang M5

- `composer ci:check` hijau.
- Gunakan screen capture dari REA untuk melakukan verifikasi/test tampilan
- Layar yang dicek: detail Pengajuan siswa (tandai surat, unggah balasan), Penerimaan Kaprog (kuota, dialog override, tandai mundur), Plotting (2 tab, penolakan batas 10), Surat Tugas Kaprog dan guru, Bimbingan siswa dan guru, PDF surat tugas (bandingkan dengan contoh asli).

---

## M6: Pengesahan Laporan 5-TTD dan Portal Eksternal

**Goals**: laporan final dapat dibawa dari unggahan sampai sah (legit) lewat lima tanda tangan, termasuk dua penanda tangan eksternal tanpa akun. Mekanisme tautan dan OTP dibangun sekali di sini untuk dipakai penguji dan penilaian industri di M7.

### Task 6.1: Laporan final, versi, stepper, pratinjau

**Harus**

- `UploadFinalReport` (setelah Bagian Akhir; PDF ≤ 20 MB; validasi ekstensi, MIME `finfo`, tanda `%PDF-`; SHA-256), `UploadRevision` (PDF, versi berikutnya, kembali ke step yang menolak).
- Status laporan (`menunggu_bagian_akhir` … `legit`) dan `report_versions`.
- Komponen `ApprovalStepper` dan `PdfPreview` (iframe bila `navigator.pdfViewerEnabled`, selain itu "Buka PDF"; pemilih versi).
- Layar siswa **Laporan** (unggah, stepper, catatan reject, unggah revisi).
  **AC**
- AC-55, AC-68.
- M6.1-1: laporan Word ditolak dengan petunjuk mengekspor ke PDF, juga untuk revisi.

### Task 6.2: Rantai tanda tangan internal (langkah 1, 2, 5)

**Harus**

- `ApproveStep`, `RejectStep` (catatan ≥ 10 karakter), `BulkApprove` (per item satu transaksi, hasil per item, sinkron sampai 200 item, `current_password` per aksi, server menghitung ulang daftar), `SignerUniquenessGuard` dipakai ulang tanpa diubah, tidak ada rollback rantai (BR-31).
- Legit: `legit_at`, notifikasi siswa dan Kaprog, lembar pengesahan (dibuat saat pertama diunduh, memuat versi per penanda tangan, QR ke versi final, penanda "TTD basah oleh Hubin" bila fallback) beserta template `lembar-pengesahan.blade.php`.
- Layar: guru "ACC Laporan Final" (mengisi slot 5.3), Kaprog **Laporan tab Antrean TTD 2** (tab Monitoring milik 8.3), Kepsek **TTD** dan **Riwayat** (mobile, panel ringkasan, hasil per laporan).
  **AC**
- AC-29, AC-54.
- M6.2-1: step N tidak dapat ditandatangani sebelum step N-1 `approved`.
- M6.2-2: bulk 50 laporan internal selesai ≤ 10 detik pada data uji.

### Task 6.3: Portal eksternal inti (tautan dan OTP)

**Harus**

- `IssueLink`, `RevokeLink` untuk tiga tujuan (`defense`, `report_signing`, `industry_assessment`), token acak ≥ 40 karakter dengan hash saja disimpan, satu tautan aktif per target (`active_key`).
- `RequestOtp`, `VerifyOtp` (6 digit, hash, 5 menit, 3 percobaan), guard `external` dengan sesi dan cookie terpisah, `ExternalAccess` memeriksa tautan pada tiap request, sesi 24 jam, membuka ulang tautan selalu meminta OTP, sesi berakhir setelah tugas terakhir.
- Rate limit OTP (3 percobaan + 10/menit/IP) dan respons seragam (BR-50).
- Layar: `ExternalLayout`, verifikasi OTP, tautan tidak valid, selesai; Hubin **Tindak Lanjut tab Link Eksternal** (cabut dan terbit ulang beralasan); Tombol terbit ulang untuk guru/Kaprog ada di layar task pemakainya (7.3 untuk penilaian industri, 7.4 dan 7.5 untuk penguji); Action-nya milik 6.3.
  **AC**
- AC-27, AC-28, AC-51, AC-81.
- M6.3-1: tautan yang dicabut langsung menutup sesi aktifnya.
- M6.3-2: penerbitan ulang tautan bersamaan menyisakan satu tautan aktif.

### Task 6.4: Penanda tangan eksternal (langkah 3 dan 4) dan fallback

**Harus**

- Portal **Penanda tangan**: satu tautan memuat semua laporan yang menunggu, pratinjau dan versi, setujui satuan/massal, tolak dengan catatan wajib.
- `FallbackSign` (Hubin: alasan wajib, bukti TTD basah, `method=fallback`, audit), notifikasi tautan TTD 3/4 dan signer belum terverifikasi.
- Hubin **Tindak Lanjut tab Fallback TTD**. Tab Step Eksternal Macet milik 8.2.
  **AC**
- AC-04, AC-30, AC-31, AC-52.
- M6.4-1: satu orang tidak menandatangani dua step untuk siswa yang sama kecuali pengecualian Hubin beralasan.

### Gerbang M6

- `composer ci:check` hijau.
- Gunakan screen capture dari REA untuk melakukan verifikasi/test tampilan
- Layar yang dicek: Laporan siswa (stepper tiap keadaan, reject, revisi), ACC guru, antrean TTD 2 Kaprog, TTD Kepsek (ponsel, ringkasan, hasil per laporan), portal eksternal (OTP, penanda tangan, tautan tidak valid, selesai), Tindak Lanjut (2 tab), lembar pengesahan.

---

## M7: Penilaian, Sidang, dan Nilai Akhir

**Goals**: formulir dan Skema Penilaian dapat dikonfigurasi, pembimbing industri dan penguji mengisi nilai lewat tautan, Kaprog menjadwalkan sidang, memfinalkan dan merilis nilai akhir, dan siswa melihatnya.

### Task 7.1: Formulir Penilaian

**Harus**

- `SaveForm`, `DuplicateForm`, struktur Bagian → Butir, opsi Alokasi Waktu, Kehadiran, Catatan, kunci setelah ada penilaian terisi (`locked_at`; perbaikan lewat duplikat).
- `Base/AssessmentTemplateSeeder`: template formulir industri untuk `PPLG` (formulir "RPL" sekolah) dan `DKV` (opsi Kehadiran dan Catatan aktif di PPLG, tidak di DKV) sesuai contoh formulir sekolah. Enam jurusan lain tidak punya template; Kaprog membuat formulir dari kosong atau duplikat ⚠ OQ-7.
- Layar Kaprog **Penilaian tab Formulir** (`AssessmentFormEditor`, pratinjau cetak desktop, banner terkunci).
  **AC**
- AC-32, AC-76, AC-77.
- M7.1-1: Bagian boleh hanya teks penjelas (mis. "UMUM" pada DKV) dan butir boleh berdeskripsi panjang.

### Task 7.2: Skema Penilaian

**Harus**

- `SaveScheme`, `PublishScheme` (draft → published, total bobot wajib 100%, ambang opsional, satu Skema terbit per jurusan-periode, terkunci setelah ada nilai akhir difinalkan), `SchemeValidator`, `GradeCalculator` (`BigDecimal`, `HALF_UP` dua desimal; Alokasi Waktu, kehadiran, catatan tidak ikut hitungan).
- Layar Kaprog **Penilaian tab Skema Penilaian** (`SchemeEditor`).
  **AC**
- AC-33.
- M7.2-1: uji unit `GradeCalculator`: komponen 80 dan 90 berbobot 50:50 menghasilkan 85,00; pembulatan `HALF_UP`.
- M7.2-2: Skema terkunci menolak ubah; duplikat dapat diubah.

### Task 7.3: Penilaian industri

**Harus**

- `SubmitIndustryAssessment` (kunci per siswa saat submit, tanpa revisi), jendela mulai H-1 bulan sebelum tanggal selesai PKL terakhir di grup, tautan per perusahaan + jurusan mencakup semua siswa aktif (BR-40 sampai BR-43), penerbitan ulang hanya membuka siswa yang belum dinilai. Siswa mundur tidak ikut.
- Layar guru **Penilaian (Industri)** (tombol buat/terbit ulang/salin tautan, tombol nonaktif dengan tanggal mulai), portal **Penilaian industri** (`AssessmentMatrix`: matriks siswa × butir, progres, kehadiran dan catatan sesuai opsi). Pemakaian `IssueLink` milik 6.3.
  **AC**
- AC-08, AC-37.
- M7.3-1: sebelum jendela terbuka tombol buat tautan nonaktif dan menampilkan tanggal mulai.

### Task 7.4: Sidang dan penilaian penguji

**Harus**

- `ScheduleDefense`, `RescheduleDefense`, `MarkAbsent` (jadwal lama diarsipkan), `ScheduleRetake` (`attempt_no`), peringatan bentrok penguji/ruang dengan `acknowledge_conflict`, durasi slot dari Pengaturan.
- Pool Siap Sidang dengan ceklis kesiapan (hanya laporan legit dan Skema terbit yang menghalangi).
- `SubmitDefenseScore` (kunci saat submit), portal penguji (daftar sidang, form nilai, "Simpan & selesaikan" lanjut ke siswa berikutnya, laporan siswa baca saja).
- Daftar hadir dan berita acara (template dan stream tanpa simpan).
- Layar Kaprog **Sidang tab Pool Siap Sidang** dan **Jadwal**; siswa **Sidang**. Tab **Nilai** milik 7.5.
  **AC**
- AC-06, AC-07, AC-56, AC-80.
- M7.4-1: penguji hanya membuka sidang yang ditugaskan kepadanya; sidang lain 404 seragam.

### Task 7.5: Buka kunci, finalisasi, rilis nilai, cetak formulir

**Harus**

- `UnlockDefenseScore` (alasan wajib, terbit ulang tautan penguji, nilai lama berlaku sampai submit ulang), `FinalizeGrade` (ditahan bila komponen kurang, snapshot komponen, `is_pass` NULL bila tanpa ambang, finalisasi ulang menggantikan), `ReleaseGrades` (per siswa atau massal jurusan + periode, panel ringkasan, notifikasi).
- `AssessmentFormPrinter` dan template `formulir-penilaian.blade.php` sesuai DESIGN (identitas, tempat dan waktu prakerin, pimpinan industri, **NIK garis isian kosong**, pembimbing sekolah dan NIP, nilai yang sudah masuk); tombol cetak untuk Hubin, Kaprog, guru terkait.
- Layar Kaprog **Sidang tab Nilai**; siswa **Nilai** ("belum dirilis" lalu nilai dan rincian).
  **AC**
- AC-35, AC-36, AC-38, AC-39, AC-46, AC-79.
- M7.5-1: sidang ulang mengarsipkan nilai lama dan nilai terbaru berlaku; finalisasi ulang harus dirilis ulang.

### Gerbang M7

- `composer ci:check` hijau.
- Gunakan screen capture dari REA untuk melakukan verifikasi/test tampilan
- Layar yang dicek: editor formulir (terkunci dan terbuka), editor Skema (total bobot ≠ 100%), Pool/Jadwal sidang (penanda bentrok), portal penguji, matriks penilaian industri (360px), tab Nilai, siswa Sidang dan Nilai, PDF formulir penilaian, daftar hadir, berita acara.

---

## M8: Surat Keterangan, Pengingat, Dashboard, Monitoring, Ekspor

**Goals**: siklus PKL tertutup dengan surat keterangan, semua pengingat dan daftar macet berjalan, setiap peran punya dashboard kotak masuk dan detail siswa, dan Hubin dapat mengekspor dan melihat audit.

### Task 8.1: Surat keterangan PKL

**Harus**

- `IssueCompletionLetter` (nilai harus dirilis dan memenuhi ambang bila ada; tanpa ambang boleh untuk semua yang dirilis; scan TTD Kepsek wajib; format `keterangan` harus sudah diisi), template `surat-keterangan.blade.php`, notifikasi siswa.
- Layar Hubin **Persuratan tab Surat Keterangan** (banner bila scan belum ada).
  **AC**
- AC-57.
- M8.1-1: format `keterangan` masih placeholder → penerbitan ditolak dengan pesan mengarahkan ke Pengaturan.

### Task 8.2: Pengingat dan daftar macet

**Harus**

- `StuckDetector`, `SendDailyReminders`, jadwal harian 07.00 (BR-22 a sampai d, `last_reminded_at` dengan `UPDATE … WHERE`), jendela penilaian industri dan pengingat H-7, hari kerja lewat `BusinessDays`.
- Hubin **Tindak Lanjut tab Step Eksternal Macet** (kirim ulang tautan satu klik).
  **AC**
- AC-40, AC-53.
- M8.2-1: pengingat yang sama tidak terkirim dua kali dalam satu hari.

### Task 8.3: Dashboard, Beranda, monitoring, detail siswa

**Harus**

- Dashboard semua peran: kartu tugas, kartu metrik M3 dan M6, daftar macet; Beranda siswa (`NextStepCard`, `FlowMap`).
- Walas **Monitoring**, Kaprog **Laporan tab Monitoring**, **Detail siswa** (Kaprog dan Hubin penuh; Walas, Guru baca saja; siswa dirinya).
- Pembuktian cakupan pencarian daftar (`visibleTo` sebelum `q`).
  **AC**
- AC-41, AC-59.
- M8.3-1: M3 dan M6 sama dengan hitungan basis data pada data uji.

### Task 8.4: Ekspor akreditasi dan audit log

**Harus**

- Ekspor Excel sinkron (`FromQuery`, `chunkById`, berkas sementara dihapus, kolom BR-61, filter periode), tanpa berkas parsial saat gagal.
- Hubin **Laporan** tab **Ekspor Akreditasi** dan **Audit Log** (filter, hanya Hubin).
  **AC**
- AC-44.
- M8.4-1: ekspor memuat kolom default BR-61 termasuk nomor surat dan nilai akhir.

### Gerbang M8

- `composer ci:check` hijau.
- Gunakan screen capture dari REA untuk melakukan verifikasi/test tampilan
- Layar yang dicek: dashboard semua peran, Beranda siswa tiap tahap, Monitoring Walas/Kaprog, Detail siswa, Persuratan tab Surat Keterangan, Tindak Lanjut tab Step Eksternal Macet, Laporan Hubin (2 tab), PDF surat keterangan.

---

## M9: Pengerasan dan Kesiapan Go-Live

**Goals**: aplikasi memenuhi semua target TRD §18 dan gerbang pre-deploy §21.4. Tidak ada fitur baru; 69 AC dituntut penuh oleh `app:ac-coverage`.

### Task 9.1: Kualitas frontend menyeluruh

**Harus**

- Tes Playwright alur kritis tiap peran di 360px dan desktop, tes axe, linter DESIGN, kontras, JavaScript awal ≤ 200 KB gzip.
  **AC**
- M9.1-1: semua halaman utama tiap peran lolos axe tanpa pelanggaran serius.
- M9.1-2: tidak ada gulir mendatar di 360px kecuali dalam wadah tabel/matriks.

### Task 9.2: Performa, keamanan, observabilitas

**Harus**

- Pasang Laravel Pulse (Gate `viewPulse`), CSP ditegakkan (dari `report-only`), pemeriksaan header, uji beban k6 (500 pengajuan/10 menit; TTD massal ≥ 200 laporan), durasi penerbitan surat dan ekspor.
  **AC**
- M9.2-1: p95 server ≤ 500 ms, LCP ≤ 2,5 detik, penerbitan satu surat ≤ 2 detik, bulk 50 laporan ≤ 10 detik, ekspor satu periode ≤ 30 detik.
- M9.2-2: tidak ada pelanggaran CSP tersisa; PDF tetap tampil di dalam halaman.

### Task 9.3: Infrastruktur produksi dan pemulihan

**Harus**

- Konfigurasi Redis dan S3-compatible, penyedia email produksi (SPF/DKIM/DMARC, `MAIL_DEV_RECIPIENT` kosong), `deploy/` (Nginx, Supervisor, cron, skrip), `spatie/laravel-backup`, runbook pemulihan **diuji sekali**.
  **AC**
- M9.3-1: unggah/unduh, antrean, dan PDF lolos ulang setelah pindah ke Redis dan S3.
- M9.3-2: runbook pemulihan berhasil ke instans uji dan RTO ≤ 4 jam terbukti.

### Task 9.4: UAT dan konfirmasi sekolah

**Harus**

- Uji manual per peran dan alur dari AC dan PRD §7 tanpa temuan terbuka, PDF di perangkat nyata (desktop dan Chrome Android), kemiripan surat pengantar, surat tugas, dan formulir penilaian dengan contoh asli.
- Konfirmasi tertulis PRD §12 dan retensi/privasi (BR-55) sebelum data siswa asli masuk; `retention_enabled` tetap `false`.
  **AC**
- M9.4-1: seluruh butir PRD §12 berstatus dikonfirmasi atau punya keputusan tertulis.
- M9.4-2: tidak ada data siswa asli di database development atau seeder.

### Gerbang M9

- `composer ci:check` hijau dengan 69 AC tercakup.
- Gunakan screen capture dari REA untuk melakukan verifikasi/test tampilan
- Layar yang dicek: seluruh alur tiap peran di 360px dan desktop.

---

## Lampiran: Keputusan Terbuka

Default dipakai sampai dijawab; jawaban mengubah nilai atau teks, bukan struktur milestone.

**Sudah dijawab sekolah**

| ID   | Keputusan                                                                                                                                                                                    |
| ---- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| OQ-1 | `.a` dan `.1` adalah sisipan opsional dari Tata Usaha (surat mundur tanggal, rangkaian surat sejenis, nomor dipecah); tanpa sisipan bila surat normal. Berlaku via token `{sisipan}` (§1.2). |
| OQ-2 | Nomor urut adalah hitungan surat resmi keluar sekolah secara umum, satu penghitung bersama; Hubin dapat menyelaraskan lewat Pengaturan (1.5).                                                |
| OQ-3 | Unik `(tahun ajaran, nomor surat)`, format tidak ditambah tahun.                                                                                                                             |

**Masih terbuka**

| ID    | Pertanyaan                                                                                                                                                                  | Default yang dipakai                                                        | Terdampak     |
| ----- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------- | ------------- |
| OQ-4  | Format nomor surat keterangan PKL.                                                                                                                                          | Placeholder; terbit ditolak sampai diisi                                    | 8.1           |
| OQ-5  | Kode pos kop: `17134` (surat pengantar) atau `17131` (surat tugas)?                                                                                                         | `17134`                                                                     | 4.1           |
| OQ-6  | Nama resmi TKR dan TP: "Teknik Otomotif" dan "Teknik Mesin" atau nama lengkap lama? "Desain & Produksi Busana" ditulis "dan".                                               | Nama baru, kata "dan"                                                       | 2.1           |
| OQ-7  | Contoh formulir penilaian RPL/DKV dan surat tugas visitasi belum diunggah; redaksi tujuan pada foto surat tugas tidak terbaca utuh; enam jurusan lain belum punya formulir. | Redaksi disusun dari foto dan dikonfirmasi saat PDF dibandingkan di gerbang | 5.2, 5.4, 7.1 |
| OQ-8  | Guru non-PNS memakai NIGB, dan "Jabatan" tidak ada di skema `staff_profiles`.                                                                                               | Tampil `nip` bila ada; Jabatan teks tetap "Guru"                            | 5.2           |
| OQ-9  | "Sejak awal periode berjalan": penghitung reset tiap tahun ajaran (Juli) atau tiap tahun kalender (Januari)?                                                                | Tahun ajaran (PRD §12); Hubin dapat menyelaraskan penghitung                | 4.1           |
| OQ-10 | Surat mundur tanggal memerlukan tanggal surat yang bisa diubah Hubin? Skema saat ini memakai tanggal terbit.                                                                | Tanggal surat = tanggal terbit; hanya nomor yang bisa dimundurkan           | 4.2           |
