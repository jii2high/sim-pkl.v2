# TRD: Sistem Informasi Manajemen PKL SMKN 1 Kota Bekasi (v2.0)

**Status**: Draf untuk review tim.
**Lingkup dokumen**: hanya kebutuhan sistem: arsitektur, stack sisi server, konkurensi, penyimpanan, keamanan teknis, performa, operasional, deployment, dan strategi pengujian. Perilaku produk ada di `PRD.md` (v6). Library frontend, komponen UI, dan tampilan halaman ada di `DESIGN.md`. Skema basis data ada di `schema.sql` (perubahan yang diminta TRD ini dicatat di §6.4).
**Konvensi**: `KT-xx` = keputusan teknis. ID tidak dipakai ulang dan ditambahkan di akhir deret. `BR-xx` dan `AC-xx` merujuk ke PRD, kecuali yang didefinisikan di §2.2 (dipindahkan dari PRD karena bukan aturan bisnis). `[ASUMSI]` = keputusan sementara sampai dikonfirmasi. `[VERIFIKASI]` = detail yang bergantung versi paket dan harus dicek saat dipasang.
**Aturan rujukan**: bila TRD dan PRD berbeda soal perilaku produk, PRD yang menang. Bila berbeda soal cara teknis, TRD yang menang.

---

## 1. Ringkasan dan Prinsip Teknis

Aplikasi web satu kesatuan (monolit modular) berbasis Laravel dengan antarmuka React lewat Inertia. Dipakai ±1.752 siswa serta guru, staf, dan pihak industri, sebagian besar dari Android + Chrome di jaringan 4G dengan layar 360px.

**Prinsip**

1. **Kebenaran ada di database, bukan di cache atau antrean.** Semua invarian bisnis (nomor surat, satu pengajuan aktif, satu tautan aktif, batas anggota kelompok) dijaga constraint dan lock MySQL. Redis dan antrean boleh mati tanpa merusak data (KT-01).
2. **Otorisasi selalu di server.** Tombol nonaktif bukan otorisasi (§2.2, BR-33). Data yang disamarkan tidak pernah dikirim ke klien (BR-08).
3. **Satu aksi bisnis = satu Action class = satu transaksi**, dengan riwayat, audit, dan notifikasi (setelah commit) di dalamnya.
4. **Bawaan Laravel dulu.** Paket tambahan hanya bila ada kebutuhan PRD yang tidak tertutup bawaan.
5. **Sesedikit mungkin proses server.** Satu worker antrean dan satu cron; tidak ada WebSocket, konverter dokumen, atau worker khusus (KT-26).
6. **Development sederhana, pre-deploy menambah.** Development hanya butuh MySQL; Redis, S3, dan penyedia email produksi dipasang saat pre-deploy tanpa mengubah kode (KT-02).
7. **Setiap AC punya tes otomatis** dan dilacak otomatis (§20).

## 2. Item yang Didelegasikan PRD ke TRD

### 2.1 Keputusan

| Item di PRD                                  | Keputusan                                                                                  | Bagian       |
| -------------------------------------------- | ------------------------------------------------------------------------------------------ | ------------ |
| Angka performa dan target pemulihan (§9 PRD) | LCP ≤ 2,5 detik, p95 server ≤ 500 ms, RPO ≤ 24 jam, RTO ≤ 4 jam                            | §18          |
| Panjang OTP                                  | 6 digit numerik, di-hash                                                                   | §8           |
| Mekanisme lock, token, job                   | Lock baris MySQL, token acak ter-hash, queue bernama                                       | §8, §9, §13  |
| Kode status HTTP                             | 401, 403, 404, 409, 419, 422, 429, 500, 503                                                | §7.5         |
| Pembuatan PDF dan ekspor                     | Sinkron di dalam request                                                                   | §11.2, §15.2 |
| Jumlah baris per halaman (DESIGN)            | 15-25 baris, paginasi server                                                               | §16.1        |
| Backup dan pemulihan                         | Snapshot Lightsail + `spatie/laravel-backup` ke S3-compatible; pemulihan lewat runbook SSH | §18.3        |
| Penyimpanan berkas                           | Disk lokal saat development, S3-compatible saat pre-deploy                                 | §11.3        |
| Batas idle sesi                              | `SESSION_LIFETIME` 60 menit                                                                | §7.3         |

### 2.2 Kebutuhan sistem yang dipindahkan dari PRD

Item berikut dulunya BR/AC di PRD v5 tetapi bukan aturan bisnis. ID dipertahankan dan tes AC-nya dilacak bersama AC PRD (§20.2).

| ID                    | Kebutuhan                                                                                                                        | Mekanisme  |
| --------------------- | -------------------------------------------------------------------------------------------------------------------------------- | ---------- |
| BR-05                 | Submit atau approval ganda tidak menghasilkan data, surat, nomor, atau notifikasi ganda                                          | §9.3       |
| BR-33                 | Setiap aksi diperiksa terhadap peran aktif dan cakupan data (kelas, jurusan, kepemilikan, tautan)                                | §7.2       |
| BR-50                 | Pesan galat tidak membocorkan keberadaan akun, data, atau tautan                                                                 | §7.5, §8.2 |
| BR-15 (bagian sistem) | Nomor surat tidak pernah duplikat                                                                                                | §9.2       |
| BR-61 (bagian sistem) | Ekspor yang gagal tidak menghasilkan berkas parsial                                                                              | §15.2      |
| BR-63                 | Pengguna dapat keluar dari perangkat ini atau semua perangkat; halaman yang sudah ditutup tidak menampilkan data setelah keluar  | §7.3       |
| BR-64                 | Sesi berakhir karena tidak aktif, dengan peringatan sebelum habis; satu batas untuk semua peran internal                         | §7.3       |
| BR-66                 | Password diganti → sesi lain berakhir; akun dinonaktifkan → semua sesi berakhir; peran dicabut → aksi peran itu langsung ditolak | §7.2, §7.3 |
| BR-69                 | Portal eksternal: sesi berakhir setelah tugas terakhir; membuka ulang tautan selalu melewati OTP                                 | §8.2       |
| BR-82 (bagian sistem) | Pencarian pada daftar hanya mengembalikan data dalam cakupan peran                                                               | §14.1      |

**Acceptance Criteria yang dipindahkan**

- AC-11 (BR-33): _Given_ pengguna berperan Guru dan Kaprog dengan peran aktif Guru, _When_ membuka aksi khusus Kaprog atau meminta peran yang tidak ia miliki, _Then_ ditolak (403) dan ganti peran tidak menampilkan data peran sebelumnya.
- AC-15 (BR-15): _Given_ dua penerbitan surat bersamaan untuk jenis dan tahun ajaran sama, _When_ keduanya diproses, _Then_ nomor berurutan berbeda tanpa duplikat.
- AC-44 (BR-61): _Given_ proses ekspor gagal di tengah jalan, _Then_ tidak ada berkas yang terunduh dan Hubin dapat mengulang ekspor.
- AC-47 (BR-63): _Given_ pengguna login di dua perangkat, _When_ memilih "keluar dari semua perangkat" di perangkat A, _Then_ permintaan berikutnya dari perangkat B ditolak dengan pesan sesi berakhir.
- AC-48 (BR-63): _Given_ pengguna sudah keluar, _When_ menekan tombol kembali, _Then_ tidak ada data akun yang tampil dan pengguna diarahkan ke login.
- AC-49 (BR-64): _Given_ sesi tidak aktif melewati batas, _When_ pengguna melakukan aksi, _Then_ ditolak dengan pesan sesi berakhir; peringatan sudah muncul sebelum batas.
- AC-50 (BR-66): _Given_ Hubin menonaktifkan akun, _Then_ semua sesi aktif akun itu langsung berakhir.
- AC-51 (BR-69): _Given_ penguji menyelesaikan penilaian siswa terakhirnya, _Then_ sesinya berakhir dan halaman "selesai" tampil.
- AC-59 (BR-82): _Given_ Walas mencari nama siswa dari kelas lain pada daftar, _Then_ hasil tidak menampilkan siswa itu, juga tidak sebagai jumlah.
- AC-81 (BR-50): _Given_ OTP salah, tautan tidak valid, atau objek di luar cakupan, _Then_ pesan dan bentuk respons sama dengan kasus data tidak ada, tanpa mengungkap data target.

## 3. Arsitektur

### 3.1 Gambaran

```
Android/Chrome ──HTTPS──► Nginx ──► PHP-FPM ── Laravel 13 (Inertia tanpa SSR)
                                                   │
                                                   ├── MySQL 8.4  (data, sesi, antrean*, cache*)
                                                   ├── Redis*     (antrean, cache) – pre-deploy
                                                   ├── Disk lokal / S3-compatible* (berkas privat)
                                                   └── SMTP       (email)
Proses latar (Supervisor): queue:work           Cron: schedule:run
(* = berbeda antara development dan produksi, lihat §21)
```

- **Satu codebase**, tiga permukaan: _internal_ (login), _publik_ (landing, FAQ, verifikasi QR), _eksternal_ (portal tautan tanpa akun).
- **Inertia tanpa SSR** [ASUMSI]: halaman publik tidak butuh SEO berat; SSR menambah proses Node di server kecil. Ditinjau ulang bila landing perlu diindeks mesin pencari.
- Tidak ada WebSocket. Badge dan notifikasi diperbarui saat halaman dimuat atau berpindah (§12.3).

### 3.2 Lapisan kode

`Route → Middleware → Controller (tipis) → FormRequest (validasi) → Action (transaksi bisnis) → Model/Service → Resource (serialisasi) → Inertia page`.

- **Controller** hanya memetakan request ke Action dan hasil ke respons.
- **FormRequest** menangani validasi bentuk data dan otorisasi awal (`authorize()` memanggil Policy).
- **Action** (`app/Actions/<Modul>/…`) menjalankan satu aksi bisnis: periksa aturan, ubah data dalam `DB::transaction`, tulis riwayat dan audit, lalu mendispatch notifikasi dan job dengan `afterCommit`.
- **Policy** memuat aturan cakupan data (kelas, jurusan, kepemilikan); **Spatie** memuat peran dan permission (§7.2).
- **Resource** membentuk data yang dikirim ke klien. Masking dan pembatasan kolom dilakukan di sini.

### 3.3 Keputusan arsitektur utama

| ID    | Keputusan                                                                                                                                                                          | Alasan                                                                                                              |
| ----- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- |
| KT-01 | Invarian bisnis dijaga MySQL (constraint + `SELECT … FOR UPDATE`), tidak bergantung Redis, `Cache::lock`, atau antrean                                                             | Menjaga kebenaran saat Redis/antrean bermasalah dan menyederhanakan tes konkurensi                                  |
| KT-02 | Semua akses ke antrean, cache, disk, dan email lewat abstraksi Laravel dan variabel `.env`; tidak ada kode yang mengasumsikan driver tertentu                                      | Redis, S3, dan SMTP produksi cukup diganti lewat konfigurasi saat pre-deploy                                        |
| KT-03 | Monolit modular dengan sub-folder per modul, bukan microservice atau paket terpisah                                                                                                | Tim kecil, satu sekolah, satu server                                                                                |
| KT-04 | Tidak ada API publik terpisah; Inertia adalah satu-satunya kontrak antara server dan klien. Endpoint JSON hanya untuk pencarian perusahaan di form pengajuan dan perpanjangan sesi | Mengurangi permukaan serangan dan duplikasi                                                                         |
| KT-05 | Zona waktu aplikasi `Asia/Jakarta`; kolom waktu memakai `DATETIME` (bukan `TIMESTAMP`); sesi MySQL `+07:00`                                                                        | Satu sekolah, satu zona; batas "23.59 WIB" (BR-48) menjadi sederhana; menghindari konversi diam-diam dan batas 2038 |
| KT-06 | Locale `id`; terjemahan bawaan Laravel lewat `laravel-lang/lang` (id); Faker `id_ID`                                                                                               | Seluruh teks antarmuka Indonesia (PRD §9)                                                                           |

## 4. Tech Stack

| Lapisan        | Pilihan                                           | Catatan                                                  |
| -------------- | ------------------------------------------------- | -------------------------------------------------------- |
| Bahasa/Runtime | PHP 8.4, Node LTS untuk build                     | `[VERIFIKASI]` versi minimum yang disyaratkan Laravel 13 |
| Framework      | Laravel 13, starter kit React (Inertia)           | Fortify, Wayfinder, Vite, Pest ikut starter kit          |
| Frontend       | React + TypeScript, Inertia                       | Library UI dan komponen: lihat `DESIGN.md`               |
| Auth           | Laravel Fortify (dari starter kit), dikustom      | §7.1                                                     |
| Otorisasi      | `spatie/laravel-permission` + Policy              | §7.2                                                     |
| Basis data     | MySQL 8.4, InnoDB, `utf8mb4`                      | `[VERIFIKASI]` bila Lightsail menyediakan 8.0 saja       |
| Sesi           | Driver `database` di semua lingkungan             | KT-07                                                    |
| Antrean/cache  | Development: `database`. Pre-deploy: Redis        | Tanpa Horizon                                            |
| Notifikasi     | Laravel Notifications (`database`, `mail`)        | §12                                                      |
| Excel          | `maatwebsite/excel`                               | §15                                                      |
| PDF            | `barryvdh/laravel-dompdf` + font Liberation Serif | KT-15                                                    |
| QR             | `endroid/qr-code` (PNG, butuh `ext-gd`)           | §11.4                                                    |
| Backup         | `spatie/laravel-backup`                           | §18.3                                                    |
| Monitoring     | Laravel Pulse; Sentry opsional (tanpa PII)        | §19                                                      |
| Kualitas       | Pest, Larastan, Pint, `vp check`, `tsc`           | §20                                                      |

**KT-07 — Sesi tetap di MySQL.** "Keluar dari semua perangkat" (BR-63) dan pencabutan sesi (BR-66) berarti menghapus semua sesi milik satu pengguna. Pada driver `database` itu satu `DELETE … WHERE user_id = ?`; pada Redis tidak praktis. Redis dipakai untuk antrean dan cache saja.

**KT-08 — Paket yang sengaja tidak dipakai.** Laravel Horizon, Laravel Octane, Laravel Reverb dan Echo, Web Push, Laravel Scout, LibreOffice, HTMLPurifier, Spatie ActivityLog (audit kustom, §19.2), Spatie Teams (peran aktif per sesi dikelola sendiri, §7.2), Telescope di produksi. Fitur yang membutuhkannya sudah keluar dari PRD v6.

**Versi terpasang, diverifikasi 30 November 2026** (`composer show`/Packagist): Laravel `13.44.1`, `inertiajs/inertia-laravel 3.8.0`, `laravel/fortify 1.44.0`, `laravel/wayfinder 0.1.23`, `pestphp/pest 5.3.7` + `pest-plugin-laravel 5.0.1` (PHPUnit `13.4.7`), `spatie/laravel-permission 8.5.1`, `maatwebsite/excel 4.0.7`, `barryvdh/laravel-dompdf 3.1.2`, `endroid/qr-code 6.1.3` (6.2 mensyaratkan PHP 8.5, ditahan), `laravel-lang/lang 15.39.2` (20.x masih RC, tidak dipakai), Vite+ `vite-plus 1.8.0` dengan `vite` di-override ke `@voidzero-dev/vite-plus-core`. Starter kit resmi Laravel React (Inertia tanpa SSR) dipakai apa adanya; `laravel/chisel` hanya alat scaffold dan tidak ada di dependensi akhir.

## 5. Struktur Folder

Struktur akhir seluruh repositori. Nama kelas dan folder kode memakai bahasa Inggris; URL dan teks antarmuka memakai bahasa Indonesia. Folder `app/Actions` adalah satu-satunya tempat status dan data bisnis diubah (§10.1).

```
sim-pkl/
├── .github/workflows/ci.yml             # composer ci:check + build, layanan MySQL
├── .env.example
├── composer.json  package.json  vite.config.ts  tsconfig.json  components.json
├── phpunit.xml  pint.json  phpstan.neon
│
├── app/
│   ├── Actions/                         # satu kelas per aksi bisnis, satu transaksi
│   │   ├── Account/                     # CreateUser, SendAccountInvitation, SetPassword,
│   │   │                                # DeactivateUser, SwitchActiveRole, LogoutAllDevices
│   │   ├── Academic/                    # ImportStudents, ImportStaff, AssignStaff, SaveJurusan,
│   │   │                                # SaveClass, SavePeriod, LockPeriod
│   │   ├── Company/                     # SaveCompany, MergeCompanies, SaveSigner, VerifySigner,
│   │   │                                # SaveExaminer, SetCompanyQuota
│   │   ├── Application/                 # SubmitApplication, CancelApplication, ApproveByKaprog,
│   │   │                                # RejectByKaprog, ApproveByWalas, RejectByWalas,
│   │   │                                # ReviseApplication, MarkLetterDelivered,
│   │   │                                # UploadCompanyReply, AcceptApplication, RejectByCompany,
│   │   │                                # MarkNoReply, MarkWithdrawn
│   │   ├── Letter/                      # IssueIntroductionLetter, IssueCompletionLetter,
│   │   │                                # CancelAndReissueLetter, UploadPrincipalSignature
│   │   ├── Supervision/                 # AssignSupervisor, ReplaceSupervisor,
│   │   │                                # IssueVisitationLetter, UploadVisitationDocument,
│   │   │                                # UploadGuidance, GiveFeedback, MarkFinalPart
│   │   ├── Report/                      # UploadFinalReport, UploadRevision, ApproveStep,
│   │   │                                # RejectStep, BulkApprove, FallbackSign
│   │   ├── External/                    # IssueLink, RevokeLink, RequestOtp, VerifyOtp
│   │   ├── Assessment/                  # SaveForm, DuplicateForm, SaveScheme, PublishScheme,
│   │   │                                # SubmitIndustryAssessment, SubmitDefenseScore,
│   │   │                                # UnlockDefenseScore, FinalizeGrade, ReleaseGrades
│   │   ├── Defense/                     # ScheduleDefense, RescheduleDefense, MarkAbsent,
│   │   │                                # ScheduleRetake
│   │   ├── Content/                     # SaveFaq, DeleteFaq
│   │   └── Settings/                    # UpdateSettings
│   ├── Console/Commands/                # CreateHubin, AcCoverage, SendDailyReminders
│   ├── Enums/                           # Role, ApplicationStatus, ReportStatus, ApprovalStep,
│   │                                    # LetterType, LetterStatus, AssessorType, DefenseStatus,
│   │                                    # ExternalLinkKind, FileCategory
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Public/                  # Landing, Faq, Verification
│   │   │   ├── Auth/                    # Login, SetPassword, Profile, Session
│   │   │   ├── Student/  Walas/  Teacher/  Kaprog/  Hubin/  Principal/
│   │   │   ├── Shared/                  # Notification, StudentDetail, FileDownload
│   │   │   └── External/                # Otp, ExaminerPortal, SignerPortal, IndustryAssessment
│   │   ├── Middleware/                  # ActiveRole, ExternalAccess, SecurityHeaders,
│   │   │                                # HandleInertiaRequests, NoStoreHistory
│   │   ├── Requests/<Area>/
│   │   └── Resources/<Area>/            # CompanyResource (masking), ApplicationResource, ...
│   ├── Jobs/                            # ProcessStudentImport, SendInvitationBatch
│   ├── Models/                          # satu model per tabel utama
│   ├── Notifications/                   # NotifyEvent (membaca config/notifications.php)
│   ├── Policies/                        # cakupan data per model
│   ├── Providers/                       # AppServiceProvider, FortifyServiceProvider,
│   │                                    # AuthServiceProvider (Gate::before)
│   ├── Services/
│   │   ├── Documents/                   # LetterRenderer, QrGenerator, LetterNumberAllocator,
│   │   │                                # LetterNumberFormatter
│   │   ├── Files/                       # FileStore, FileValidator, FileStreamer
│   │   ├── Grading/                     # GradeCalculator, SchemeValidator
│   │   ├── Scope/                       # VisibleTo (cakupan data per peran aktif)
│   │   └── Support/                     # BusinessDays, AuditLogger, SessionRevoker,
│   │                                    # SignerUniquenessGuard, StuckDetector
│   └── Support/                         # trait, value object, helper kecil
│
├── bootstrap/  public/  storage/        # bawaan Laravel (storage/app/private: berkas development)
│
├── config/
│   ├── permissions.php                  # peta Role → permission (sumber seeder dan tes matriks PRD §3)
│   ├── notifications.php                # peta kejadian → penerima, kanal (PRD §8)
│   ├── documents.php                    # kertas, font, margin PDF
│   ├── uploads.php                      # batas jenis dan ukuran berkas
│   └── (bawaan: auth, session, queue, cache, filesystems, mail, backup, ...)
│
├── database/
│   ├── migrations/                      # diturunkan dari docs/schema.sql, dikelompokkan per modul
│   ├── factories/
│   └── seeders/                         # BaseSeeder (peran, permission, pengaturan, template
│                                        # formulir RPL dan DKV), DevSeeder (hanya local)
│
├── deploy/
│   ├── nginx/sim-pkl.conf               # TLS, kompresi, client_max_body_size 25m
│   ├── supervisor/sim-pkl-worker.conf   # satu proses queue:work
│   ├── cron/sim-pkl                     # * * * * * php artisan schedule:run
│   └── scripts/                         # deploy.sh, post-deploy-check.sh
│
├── docs/
│   ├── PRD.md  TRD.md  DESIGN.md  schema.sql
│   ├── runbooks/                        # restore.md, create-hubin.md, rotate-secrets.md
│   └── school-assets/
│       ├── images/                      # logo-smkn1-kota-bekasi.png
│       └── documents/                   # contoh-surat-pengantar-pkl.pdf,
│                                        # contoh-surat-tugas-visitasi.pdf,
│                                        # contoh-formulir-penilaian-rpl.pdf,
│                                        # contoh-formulir-penilaian-dkv.pdf
│
├── lang/id/                             # terjemahan, validasi, pesan galat
│
├── resources/
│   ├── css/app.css                      # token DESIGN.md → CSS variables (@theme)
│   ├── views/
│   │   ├── app.blade.php                # shell Inertia
│   │   ├── letters/                     # template PDF di dalam kode (KT-27): _kop,
│   │   │                                # surat-pengantar, surat-tugas-pembimbing,
│   │   │                                # surat-tugas-visitasi, lembar-pengesahan,
│   │   │                                # surat-keterangan, formulir-penilaian,
│   │   │                                # daftar-hadir-sidang, berita-acara-sidang
│   │   └── mail/                        # Markdown mailable (terminologi baku DESIGN)
│   └── js/
│       ├── app.tsx
│       ├── layouts/                     # InternalLayout, PublicLayout, ExternalLayout
│       ├── pages/
│       │   ├── public/                  # landing, faq, verification
│       │   ├── auth/                    # login, set-password, forgot-password, profile
│       │   ├── student/                 # home, applications/*, documents, guidance, report,
│       │   │                            # defense, grade
│       │   ├── walas/                   # dashboard, gate, monitoring
│       │   ├── teacher/                 # dashboard, guidance/*, assignment-letters,
│       │   │                            # industry-assessment
│       │   ├── kaprog/                  # dashboard, applications, plotting, assignment-letters,
│       │   │                            # reports, defense, assessment (forms, schemes)
│       │   ├── hubin/                   # dashboard, master-data, accounts, academic-year,
│       │   │                            # letters, follow-up, faq, reports, settings
│       │   ├── principal/               # dashboard, signing, history
│       │   ├── external/                # verify-otp, examiner/*, signer, industry-assessment,
│       │   │                            # invalid-link, done
│       │   ├── shared/                  # notifications, student-detail
│       │   └── errors/                  # 403, 404, 409, 419, 429, 500, 503
│       ├── components/
│       │   ├── ui/                      # shadcn/ui (hasil CLI)
│       │   └── app/                     # komponen custom DESIGN.md: NextStepCard, FlowMap,
│       │                                # StatusTimeline, StatusBadge, QuotaIndicator,
│       │                                # ApprovalStepper, ConfirmSummary, BulkResult,
│       │                                # BulkActionBar, PdfPreview, ListSearch,
│       │                                # CompanyCombobox, DefenseScheduleList, SlotPicker,
│       │                                # AssessmentMatrix, AssessmentFormEditor, SchemeEditor,
│       │                                # ReadinessChecklist, StatusBanner, TaskCard,
│       │                                # MetricCard, NotificationPanel, BottomNav,
│       │                                # RoleSwitcher, AvatarMenu, VerificationResult
│       ├── hooks/  lib/  types/         # types/: tipe properti halaman dari bentuk Resource
│       ├── copy/                        # istilah baku DESIGN.md (satu sumber)
│       └── actions/  routes/            # keluaran Wayfinder (tidak disunting)
│
├── routes/
│   ├── web.php                          # akar: memuat berkas di bawah
│   ├── public.php                       # landing, faq, /verifikasi/{token}
│   ├── auth.php                         # /masuk, /keluar, /atur-password, /lupa-password, /reset-password/{token}, /sesi/*
│   ├── profile.php                      # /profil, /profil/password (auth)
│   ├── notifications.php                # /notifikasi, /notifikasi/baca-semua, /notifikasi/{id}/baca (auth)
│   ├── settings.php                     # /pengaturan, /pengaturan/ttd-kepsek, /pengaturan/nomor-surat (Hubin)
│   ├── internal.php                     # area per peran, dilindungi auth + ActiveRole
│   ├── external.php                     # /e/{token}, dilindungi ExternalAccess
│   └── console.php                      # jadwal scheduler (§13.3)
│
└── tests/
    ├── Feature/<Modul>/                 # satu tes per AC (grup AC-xx)
    ├── Unit/                            # BusinessDays, GradeCalculator, enum transisi
    ├── Concurrency/                     # MySQL sungguhan, dua koneksi
    ├── Arch/                            # aturan arsitektur (Pest arch)
    ├── Browser/                         # Playwright 360px dan desktop, axe
    └── fixtures/                        # berkas contoh pdf/docx/xlsx
```

**Modul dan pemetaan fitur (F1-F16)**

| Modul          | Fitur        | Komponen teknis utama                                                     |
| -------------- | ------------ | ------------------------------------------------------------------------- |
| `Account`      | F1           | Fortify kustom, SessionRevoker, AssignStaff                               |
| `Academic`     | F2, F13      | Master data, impor Tahun Ajaran (upsert NIS)                              |
| `Company`      | F2           | Duplikat, merge, signer, penguji                                          |
| `Application`  | F3           | State machine, kuota lunak, kelompok surat pengantar                      |
| `Letter`       | F4, F7, F14  | Nomor surat, LetterRenderer, PDF, QR, surat tugas pembimbing dan visitasi |
| `Supervision`  | F4, F5       | Plotting, bimbingan                                                       |
| `Report`       | F6           | 5-TTD, versi berkas, bulk                                                 |
| `External`     | F6, F9, F10  | Guard tautan, OTP                                                         |
| `Assessment`   | F8, F9, F10  | Formulir penilaian, Skema, GradeCalculator, cetak formulir                |
| `Defense`      | F9           | Jadwal, peringatan bentrok, daftar hadir, berita acara                    |
| `Notification` | F11          | Matriks, in-app + email                                                   |
| `Monitoring`   | F12          | Dashboard, M3 dan M6, pencarian daftar                                    |
| `Export`       | F15          | Excel sinkron                                                             |
| `Content`      | F16          | FAQ                                                                       |
| `Audit`        | lintas modul | AuditLogger                                                               |

## 6. Model Data

DDL lengkap ada di `schema.sql`. Bagian ini memuat konvensi dan constraint yang dibutuhkan TRD.

### 6.1 Konvensi

- MySQL 8.4, InnoDB, `utf8mb4_0900_ai_ci`. Primary key `bigint unsigned` auto-increment. Token publik (QR, tautan) acak panjang dan tidak berurutan, bukan ID.
- Status disimpan sebagai `string` yang dipetakan ke PHP backed enum (bukan `ENUM` MySQL) agar menambah status tidak memerlukan migrasi berat.
- Data transaksi tidak memakai soft delete. Master data dinonaktifkan (`is_active`). Relasi memakai FK `RESTRICT`, sehingga periode atau master yang sudah punya data tidak dapat dihapus (BR-60).
- Nilai penilaian memakai `DECIMAL`, tidak pernah `FLOAT` (§9.6).
- Tabel bawaan paket (`jobs`, `failed_jobs`, `job_batches`, `cache`, `cache_locks`, `sessions`, `notifications`, `password_reset_tokens`, `password_activation_tokens`, tabel Spatie, `pulse_*`) tidak diuraikan di sini.

### 6.2 Constraint yang menegakkan aturan PRD

Nama tabel dan kolom mengikuti `schema.sql`.

| Aturan                                                                    | Mekanisme                                                                                                                                                                                                                                                                            |
| ------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| BR-01 satu pengajuan aktif per siswa per periode                          | Kolom generated `applications.active_academic_year_id` = `CASE WHEN status NOT IN ('rejected','withdrawn','dibatalkan','tidak_ada_balasan') THEN academic_year_id END` (`STORED`), `UNIQUE (student_id, active_academic_year_id)`. MySQL mengizinkan banyak `NULL` pada unique index |
| BR-15 nomor surat tidak duplikat                                          | `UNIQUE (academic_year_id, letter_number)` pada `letters` + lock baris `letter_number_sequences` satu per tahun ajaran (§6.4, §9.2)                                                                                                                                                  |
| BR-49 satu tautan eksternal aktif per target                              | `external_access_links.active_key` (`purpose:person` untuk penguji dan penanda tangan, `purpose:company_period:major` untuk penilaian industri, `NULL` bila dicabut) + `UNIQUE`                                                                                                      |
| BR-14 satu kelompok surat pengantar terbuka per perusahaan per periode    | `introduction_groups.open_company_period_id` generated (terisi bila `letter_id` dan `closed_at` kosong) + `UNIQUE`; jumlah anggota ≤ 6 dijaga Action di bawah lock baris `company_periods` (§9.1)                                                                                    |
| BR-12 satu surat tugas pembimbing berlaku per guru + perusahaan + periode | `letters.active_supervision_key` (`company_period_id:supervisor_user_id` untuk surat `tugas_pembimbing` berstatus `berlaku`) + `UNIQUE`; jumlah siswa per perusahaan mengikuti kuota (default 6), tanpa batas per guru                                                               |
| Satu guru pembimbing aktif per pengajuan                                  | `supervisor_assignments.active_application_id` + `UNIQUE`                                                                                                                                                                                                                            |
| Satu jadwal sidang aktif per pengajuan                                    | `defense_schedules.active_application_id` (status `scheduled`) + `UNIQUE`                                                                                                                                                                                                            |
| Satu nilai akhir berlaku per pengajuan                                    | `final_grades.current_application_id` (`is_current`) + `UNIQUE`                                                                                                                                                                                                                      |
| Satu penilaian per formulir + siswa + sidang                              | `assessment_submissions.unique_scope_key` + `UNIQUE`                                                                                                                                                                                                                                 |
| Satu Skema terbit per jurusan + periode                                   | `grading_schemes.published_scope_key` + `UNIQUE`                                                                                                                                                                                                                                     |
| BR-44 / BR-46 struktur formulir dan Skema terkunci                        | Kolom `locked_at`; Action menolak ubah bila terisi; tes arsitektur memastikan tidak ada jalur tulis lain                                                                                                                                                                             |
| BR-54 email/website/telepon perusahaan unik                               | Kolom ternormalisasi (huruf kecil, tanpa skema/`www.`, hanya digit) + unique index                                                                                                                                                                                                   |
| Audit log tidak dapat diubah                                              | Pengguna MySQL aplikasi hanya diberi `INSERT, SELECT` pada `audit_logs` (§17.6)                                                                                                                                                                                                      |

Daftar status aktif di kolom generated `applications` adalah salinan literal dari `ApplicationStatus::inactiveValues()`; tes memastikan keduanya identik.

### 6.3 Indeks untuk dashboard dan daftar

`applications (academic_year_id, status)`, `(major_id, status)`, `(classroom_id, status)`, `(company_period_id, status)`; `report_approvals (step_no, status)`; `defense_schedules (examiner_external_person_id, scheduled_date, starts_at)` dan `(room, scheduled_date, starts_at)` untuk peringatan bentrok; `application_histories (application_id, created_at)`; `letters (letter_number)` dan `(verification_token_hash)` unik; `students (nis)` unik; indeks nama perusahaan dan nama pengguna untuk pencarian awalan (§14.1). Query lambat dicatat dengan ambang 500 ms (§19).

### 6.4 Bentuk akhir database

`schema.sql` memuat **42 tabel domain** (tabel framework dan paket tidak dihitung).

**Dibuang** dibanding rancangan sebelumnya (fitur sudah keluar dari PRD v6): `delegations`, `letter_templates`, `visitations`, `faq_categories`, `exports`, `system_failures`, `scheduled_notice_logs`, `system_maintenance_runs`, `assessment_form_nodes`, `assessment_answers`; kolom `users.must_change_password` dan `users.otp_*`, `applications.slot_reserved_at` dan `physical_doc_confirmed_at`, `files.preview_*`, `on_behalf_of_*`, `external_access_links.scope_date` dan PIN, `letters.pdf_status` dan `template_id`, FULLTEXT pada FAQ, versi formulir dan versi Skema, normalisasi skala, `students.birth_date`. Tidak ada kolom NIK (BR-99).

**Ditambah atau diubah**

1. **Identitas** (BR-99): `students` (`nisn`, `phone`, `address`), `student_enrollments.attendance_no` (nomor absen per tahun), `staff_profiles` (`nip`, `rank_title`, untuk guru, Kaprog, dan Kepala Sekolah), `majors.name` (satu nama resmi). `users.password` boleh `NULL` sampai pengguna mengatur password.
2. **Satu tahun ajaran = satu periode PKL**: `academic_years` memuat rentang tanggal rencana, `is_locked` (BR-60), dan `is_current`. Sebagian kolom lain menyebutnya `academic_year_id`.
3. **Pihak eksternal**: `external_people` (penanda tangan industri dan penguji) dan `company_contacts` (peran `pembimbing_industri` atau `kepala_industri` per perusahaan).
4. **Kuota**: `company_periods.quota_override` (NULL = `settings.quota_default`). Barisnya juga menjadi jangkar lock (§9.1). `applications.accept_override_reason` menyimpan alasan melewati kuota.
5. **Surat**: `letters.letter_type` (`pengantar`, `tugas_pembimbing`, `tugas_visitasi`, `keterangan`), `number_kind` (`pengantar`, `tugas`, `keterangan`), `status` (`berlaku`, `digantikan`, `dicabut`), `replaced_by_letter_id`, `status_reason`, `valid_from` dan `valid_until` (visitasi). `pdf_file_id` dan `principal_signature_file_id` wajib, karena surat hanya dibuat setelah PDF-nya jadi (KT-27). `letter_items` memuat siswa per surat, `letter_documents` memuat dokumentasi visitasi. Lembar pengesahan tidak berupa surat: berkas dan token QR-nya ada di `reports`.
6. **Kelompok surat pengantar**: `introduction_groups` (kelompok terbuka satu per perusahaan-periode, `letter_id`, `closed_at`) dan `introduction_group_members` (satu baris per pengajuan).
7. **Mundur**: `applications.withdrawn_at`, `withdrawn_by`, `withdrawn_reason`; `supervisor_assignments.ended_at` dan `end_reason` (`diganti` atau `mundur`); `guidance_entries.archived_at`.
8. **Laporan**: `reports.final_part_marked_at`; `report_approvals.method` (`digital` atau `fallback`), `same_signer_exception_by` dan alasannya (BR-28).
9. **Portal eksternal**: `external_access_links` (`purpose`: `defense`, `report_signing`, `industry_assessment`; `revoked_at`, `revoke_reason`) dan `external_access_challenges` (OTP ter-hash, `attempts`). Sesi eksternal berada di sesi khusus, bukan di tabel `sessions` (§8.1).
10. **Formulir penilaian** (BR-44, BR-96, BR-97): `assessment_forms` (`is_template`, `assessor_type`, `uses_time_allocation`, `has_attendance`, `has_notes`, `locked_at`), `assessment_sections`, `assessment_items`, `assessment_submissions` (`component_score`, `notes`, `sick_count`, `permit_count`, `absent_count`, `locked_at`, kolom buka kunci), dan `assessment_scores` (`score`, `time_allocation` nullable, `remark`). Template RPL dan DKV diseed sebagai baris `is_template = 1` tanpa periode; Kaprog menduplikasinya.
11. **Skema**: `grading_schemes` (`status`: `draft`, `published`, `archived`; `passing_score` nullable; `locked_at`) dan `grading_scheme_components` (formulir sumber, bobot). `final_grades` menyimpan `final_score`, `is_pass` (NULL bila tanpa ambang), dan snapshot komponen.
12. **Sidang**: `defense_schedules.attempt_no` (sidang ulang = baris baru) dan status `scheduled`, `completed`, `absent`, `cancelled`.
13. **Pengingat**: kolom `last_reminded_at` pada `guidance_entries` dan `report_approvals`, bukan tabel log. Pengingat harian lainnya dihitung dari tanggal tanpa penanda (§13.2).
14. **`settings`**: ambang macet, kuota default, masa berlaku tautan dan OTP, durasi slot sidang, masa berlaku visitasi, format nomor per jenis surat, `principal_scan_file_id`, `retention_enabled`.
15. **`imports`** (status, ringkasan, `errors_json`) untuk hasil impor (§15.1). **`faqs`** datar tanpa kategori.
16. **Pengguna MySQL kedua** untuk migrasi (hak DDL), sedangkan aplikasi berjalan dengan hak terbatas (§17.6).
17. **Pembeda implementasi dari `schema.sql`** (disetujui sekolah, Task 1.2): (1) `letter_number_sequences` menjadi **satu penghitung per tahun ajaran** untuk semua jenis surat — kolom `number_kind` dihapus dan diganti `UNIQUE (academic_year_id)`; (2) `letters.sequence_suffix VARCHAR(3) NOT NULL DEFAULT ''` ditambahkan; (3) keunikan nomor surat menjadi `UNIQUE (academic_year_id, letter_number)`, menggantikan `uq_letters_number` dan `uq_letters_number_sequence` pada `schema.sql`. Format teks nomor tetap mengikuti `settings.letter_number_format.*`; `sequence_suffix` hanya menampung akhiran bebas (mis. `A`).
18. **Urutan sesi sidang** (M7.4): `defense_schedules.session_order` (`SMALLINT UNSIGNED` default 0) menyimpan urutan tampil siswa di dalam satu sesi (tanggal + jam + ruang + penguji). Hanya presentasi; deteksi bentrok tidak berubah.
19. **Usulan perusahaan siswa** (BR-101, BR-102, M8.5): `company_proposals` (student, academic_year, nama, alamat, telepon, email, kontak CP, status `menunggu`/`divalidasi`/`ditolak`, catatan peninjau, `company_id` dan `company_period_id` hasil verifikasi). Persetujuan Hubin membuat/menyambungkan `companies` dan mengaktifkan `company_periods` tahun berjalan; tidak ada Perusahaan tanpa verifikasi.

---

## 7. Autentikasi, Sesi, dan Otorisasi

### 7.1 Autentikasi (Fortify, dikustom)

Fortify dari starter kit menangani login, lupa/reset password, dan ganti password. Hal-hal berikut dikustom (BR-52):

- **Domain**: email harus berakhiran `@smkn1kotabekasi.sch.id` (aturan validasi kustom, tidak sekadar format email).
- **Galat seragam** (AC-10): semua kegagalan login mengembalikan pesan dan waktu respons yang sama. Uji: respons email tak dikenal dan password salah tidak boleh dibedakan dari pesan maupun durasi (±beberapa puluh ms).
- **Atur password akun baru**: akun dibuat atau diimpor tanpa password (hash acak yang tidak dapat dipakai). Email berisi tautan atur password memakai mekanisme reset bawaan Fortify lewat broker Password kedua `activation` (berlaku 24 jam) `[VERIFIKASI]`; broker `users` untuk lupa password berlaku 30 menit. Hubin dapat mengirim ulang tautan (membuat token baru). Tautan sekali pakai (AC-09).
- **Kebijakan password** (BR-52): `Password::min(10)->letters()->mixedCase()->numbers()`. Pemeriksaan password bocor (`uncompromised`) tidak dipakai. Hash `bcrypt` bawaan Laravel.
- **Rate limit** (`RateLimiter` di `FortifyServiceProvider`): login 5 per menit per (email + IP); permintaan tautan atur/reset password 3 per jam per email.
- **Akun Hubin pertama** dibuat lewat perintah artisan (`app:create-hubin`) dan tercatat di audit dengan pelaku `console`. Akun lain dibuat atau diimpor di aplikasi.
- **Development**: bila `APP_ENV=local`, email memakai driver `log` sehingga tautan terbaca di `storage/logs`. Di luar `local` perilaku itu mati dan tes memastikannya.

### 7.2 Peran dan otorisasi

**Peran** didefinisikan sekali sebagai backed enum `App\Enums\Role` (enam nilai: `siswa`, `wali_kelas`, `guru_pembimbing`, `kaprog`, `hubin`, `kepala_sekolah`), diseed ke tabel `roles` Spatie. Pengguna dapat memiliki beberapa peran (`model_has_roles`). Penguji eksternal, pembimbing industri, dan kepala industri **bukan peran**; mereka memakai guard tautan (§8).

**Permission** dinamai `<sumber>.<aksi>` (mis. `application.verify`, `report.approve.step2`, `letter.issue`). Peta peran → permission berada di `config/permissions.php` dan menerjemahkan matriks PRD §3; seeder menyinkronkannya, dan satu tes berbasis data membandingkannya dengan matriks (tanda ✓/✓*).

| Kelompok permission                                                                                                                                                                                               | Peran                                      |
| ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------ |
| `application.create`, `application.cancel`, `application.mark_delivered`, `company_reply.upload`, `guidance.upload`, `report.upload`                                                                              | Siswa                                      |
| `application.verify`, `application.accept`, `application.reject_company`, `application.mark_no_reply`, `application.mark_withdrawn`, `plotting.manage`, `visitation.issue`                                        | Kaprog                                     |
| `gate.approve`                                                                                                                                                                                                    | Wali Kelas                                 |
| `guidance.feedback`, `report.approve.step1`, `visitation.document.upload`                                                                                                                                         | Guru Pembimbing                            |
| `report.approve.step2`, `defense.schedule`, `grade.finalize`, `grade.release`, `grade.unlock`, `form.manage`, `scheme.manage`                                                                                     | Kaprog                                     |
| `report.approve.step5`                                                                                                                                                                                            | Kepala Sekolah                             |
| `letter.issue`, `letter.revoke_reissue`, `principal_scan.upload`, `fallback.sign`, `settings.manage`, `master.manage`, `staff.assign`, `import.run`, `export.run`, `audit.view`, `content.manage`, `quota.manage` | Hubin                                      |
| `link.reissue`                                                                                                                                                                                                    | Guru*, Kaprog*, Hubin (override beralasan) |
| `industry_assessment.link`                                                                                                                                                                                        | Guru*, Kaprog*                             |
| `assessment_form.print`                                                                                                                                                                                           | Guru*, Kaprog*, Hubin                      |

(* = dibatasi cakupan data oleh Policy.)

**Peran aktif per sesi** (BR-52, BR-33, AC-11). Spatie secara bawaan menggabungkan permission semua peran milik pengguna, sedangkan PRD menuntut satu peran aktif. Solusinya:

1. Peran aktif disimpan di sesi (`active_role`). Middleware `ActiveRole` memvalidasi pada **setiap request** bahwa pengguna masih memiliki peran itu (BR-66); bila tidak, aksi ditolak 403 tanpa menunggu login ulang.
2. `Gate::before` menolak permission di luar peran aktif:

```php
Gate::before(function (User $user, string $ability) {
    $role = Role::tryFrom((string) session('active_role'));
    if ($role === null) return false;
    if ($role->grants($ability)) return null;                    // null → lanjut ke Policy
    return in_array($ability, Role::abilities(), true) ? false : null;
});
```

Kemampuan yang **tidak** ada di peta permission (mis. `view` pada sebuah Policy) diteruskan ke Policy; tanpa cabang itu Policy tidak akan pernah bisa memberi izin karena `Gate::before` menolak semuanya lebih dulu.

3. Mengganti peran menghapus data peran sebelumnya dari state klien: setelah ganti, halaman dimuat ulang penuh (bukan navigasi Inertia parsial) dan cache permission sisi klien dibuang (AC-11).

**Cakupan data** (kelas, jurusan, kepemilikan) ditegakkan di **Policy** dan **query scope** `visibleTo(User $user, Role $activeRole)`, bukan di permission. Sumber cakupan: `academic_staff_assignments` (Walas per kelas; Kaprog dan guru per jurusan), `supervisor_assignments`, dan kepemilikan siswa. Setiap daftar, termasuk hasil cari, wajib melewati scope; tes fitur per endpoint daftar (AC-41, AC-59) memastikan data di luar cakupan tidak muncul. Pengelolaan **Formulir dan Skema Penilaian** memakai cakupan yang lebih sempit, `managedMajorIds()`: hanya jurusan tempat pengguna ber-assignment `kaprog`, sehingga jurusan yang hanya ia bimbing sebagai guru tidak dapat dibuat, diubah, atau diduplikasi (AC-32).

**Sinkronisasi penugasan dan peran.** Menetapkan Walas, Kaprog, atau guru lewat Master Data juga memberi atau mencabut peran Spatie dalam satu transaksi (Action `AssignStaff`, permission `staff.assign`, masuk audit). Pengganti sementara dilakukan Hubin dengan mengubah penugasan lewat Action yang sama (PRD BR-81); tidak ada mekanisme delegasi terpisah. Nilai `assignment_role` (`walas`, `kaprog`, `guru`) dipetakan ke peran Spatie `wali_kelas`, `kaprog`, `guru_pembimbing`.

**Larangan penandatangan ganda (BR-28, AC-05).** Service `SignerUniquenessGuard` memeriksa riwayat tindakan siswa yang sama (gate Walas, verifikasi Kaprog, step 1-5) sebelum aksi tanda tangan. Pengecualian Hubin menyimpan `same_signer_exception_by` dan alasan, dan masuk audit.

### 7.3 Sesi dan batas waktu

Driver `database` (KT-07).

**Batas tidak aktif** (BR-64, KT-28): `SESSION_LIFETIME=60` (menit) [ASUMSI]. Lifetime bawaan Laravel adalah batas tidak aktif (dihitung dari `last_activity` yang diperbarui tiap request), sehingga tidak diperlukan middleware penegak tersendiri dan tidak ada batas maksimum. Satu nilai berlaku untuk semua peran internal; mengubahnya berarti mengubah `.env`. Setiap request internal adalah request aktif; tidak ada polling atau request latar yang memperpanjang sesi.

**Peringatan sebelum habis.** Inertia membagikan `session.expiresAt` (`now + lifetime` pada tiap respons). Klien menampilkan peringatan 60 detik sebelumnya; "Tetap masuk" memanggil `POST /sesi/perpanjang` (request aktif). Endpoint itu membalas `204` tanpa payload Inertia; klien lalu memuat ulang sebagian `session` (dan `notifications`) lewat partial reload sehingga batas baru terbaca tanpa memuat ulang halaman. Setelah habis, permintaan berikutnya mendapat 401/redirect ke login dengan tautan kembali ke halaman semula (AC-49). Isian yang belum disimpan tidak hilang karena halaman tidak di-reload otomatis (§16.2).

**Keluar** (BR-63) lewat `SessionRevoker`:

- _Perangkat ini_: `Auth::logout()`, `session()->invalidate()`, dan `Inertia::clearHistory()` pada respons.
- _Semua perangkat_: `DELETE FROM sessions WHERE user_id = ?` (AC-47).
- **Tombol kembali** (AC-48): `Inertia::encryptHistory()` dipakai pada semua halaman internal sehingga state riwayat peramban tidak terbaca setelah keluar; respons halaman terautentikasi memakai `Cache-Control: no-store`. `[VERIFIKASI]` ketersediaan fitur ini di versi Inertia yang terpasang.

**Pencabutan otomatis** (BR-66, AC-50), lewat listener: password diganti → hapus sesi pengguna selain yang sedang dipakai; akun dinonaktifkan → hapus semua sesi; password direset lewat tautan → hapus semua sesi. Peran dicabut ditangani `ActiveRole` (§7.2).

### 7.4 Cakupan data dan penyamaran kontak

- **Kontak CP (BR-08, AC-19)**: `CompanyResource` memutuskan di server. Kontak asli dikirim hanya bila (a) pengguna Kaprog/Hubin, atau (b) siswa yang pengajuannya ke perusahaan itu sudah disetujui Kaprog. Selain itu klien hanya menerima string yang sudah disamarkan; nilai asli tidak ada di properti Inertia.
- **Data pribadi siswa** (BR-99): Resource hanya memuat kolom yang dibutuhkan layar. `students.address` dan `students.phone` hanya dikirim ke siswa sendiri, Kaprog, dan Hubin, serta tercetak di surat pengantar; `students.nisn` ke peran yang membutuhkannya untuk formulir penilaian.
- **Pesan galat tidak membocorkan keberadaan data** (BR-50, AC-81): 404 dan 403 untuk objek di luar cakupan memakai pesan dan bentuk yang sama.

### 7.5 Penanganan galat dan kode status

| Status    | Dipakai untuk                                                                             | Tampilan                                                |
| --------- | ----------------------------------------------------------------------------------------- | ------------------------------------------------------- |
| 401       | Sesi habis / belum login (permintaan non-Inertia)                                         | Redirect ke login + tautan kembali                      |
| 403       | Peran/cakupan tidak sesuai (AC-11)                                                        | Halaman "Akses ditolak"                                 |
| 404       | Tidak ditemukan atau di luar cakupan                                                      | Halaman "Tidak ditemukan"                               |
| 409       | Konflik keadaan: transisi sudah terjadi, aksi ganda                                       | Pesan konflik dengan langkah berikutnya                 |
| 419       | Token CSRF kedaluwarsa                                                                    | Kembali ke halaman dengan pesan sesi habis              |
| 422       | Validasi dan aturan bisnis yang ditolak (mis. kuota perusahaan penuh, scan TTD belum ada) | Galat di bawah kolom atau pesan, fokus ke galat pertama |
| 429       | Rate limit                                                                                | Halaman/pesan "Terlalu banyak percobaan" + waktu tunggu |
| 500 / 503 | Kegagalan server / mode pemeliharaan                                                      | Halaman "Terjadi kesalahan" tanpa kode teknis           |

Exception handler merender halaman Inertia `Errors/<status>` untuk permintaan Inertia dan JSON seragam untuk permintaan JSON. Pesan memakai teks Indonesia dari `lang/id`.

---

## 8. Portal Eksternal

Penguji, Pembimbing Industri, dan Kepala Industri tidak punya akun (PRD §3). Ketiganya memakai **satu mekanisme yang sama**: tautan + OTP email (KT-29).

### 8.1 Model akses

- Tabel `external_access_links` (token ter-hash) dan `external_access_challenges` (OTP ter-hash). Token mentah hanya ada di email/URL; database menyimpan `sha256(token)`.
- URL: `/e/{token}` (≥ 40 karakter acak, `Str::random`). Lookup memakai hash, bukan token mentah.
- **Guard terpisah** `external`: state sesi disimpan di sesi khusus (`ext_link_id`, `ext_verified_at`), bukan di `users`, dengan cookie sesi terpisah. Middleware `ExternalAccess` memeriksa pada setiap request bahwa tautan masih aktif (belum dicabut, belum kedaluwarsa, tidak diblokir karena percobaan salah). Pencabutan tautan langsung menutup sesi aktifnya.
- **Satu tautan aktif per target** (BR-49, AC-27): ditegakkan constraint (§6.2). Menerbitkan ulang menandai tautan lama `revoked`, membuat yang baru, dan mengirim email, dalam satu transaksi.
- **Cakupan tautan**:
    - Penguji: per penguji; memuat sidang yang ditugaskan kepadanya dan belum dinilai. Setelah kunci nilai dibuka (BR-37), tautan diterbitkan ulang dan memuat siswa yang dibuka itu.
    - Penanda tangan (TTD 3/4): satu tautan per penanda tangan individu yang memuat semua laporan yang menunggunya (BR-70, AC-52). Daftar dihitung saat halaman dibuka, jadi laporan baru yang sampai ke step yang sama ikut tampil selama tautan aktif.
    - Penilaian industri: per perusahaan + jurusan + periode (BR-40).
- **Masa berlaku** [ASUMSI, BR-49]: tautan 7 hari, OTP 5 menit (maks. 3 percobaan), sesi 24 jam; semuanya dibaca dari `settings`.

### 8.2 Verifikasi

- **OTP**: 6 digit, dihasilkan `random_int`, dikirim ke email signer atau penguji saat tombol "Kirim kode" ditekan, disimpan sebagai hash dan dibandingkan dengan `Hash::check`.
- Salah 3 kali → tautan menjadi tidak valid (AC-28), dan Kaprog atau Hubin dapat menerbitkan ulang. Pesan galat netral dan tidak mengungkap data target (BR-50, AC-81).
- Membuka ulang tautan selalu menghapus sesi eksternal yang ada dan meminta OTP lagi (BR-69).
- Pembatasan laju tambahan per IP dan per tautan; semua percobaan dihitung walau tautan tidak ada, agar tidak membocorkan keberadaan tautan.
- Sesi berakhir otomatis setelah tugas terakhir selesai (AC-51).

### 8.3 Fallback

Pengingat otomatis (BR-22) dijalankan scheduler (§13.3). Fallback TTD basah (BR-29) adalah aksi Hubin (`fallback.sign`) yang mewajibkan alasan dan berkas bukti, mengisi `method = fallback`, dan masuk audit (AC-31).

---

## 9. Konkurensi, Idempotensi, dan Aksi Massal

Prinsip: **lock baris MySQL di dalam transaksi, urutan lock konsisten, coba ulang bila deadlock** (`DB::transaction($fn, attempts: 3)`). Tes konkurensi memakai MySQL sungguhan (§20.3).

### 9.1 Kuota, kelompok surat, dan batas surat tugas (BR-02, BR-14, BR-12)

**Kuota (BR-02) adalah batas lunak.** Kuota terpakai = `COUNT(*)` pengajuan `sedang_pkl` pada perusahaan dan periode itu. Tidak ada reservasi, penghitung terpisah, atau lock kuota. `AcceptApplication` me-lock baris pengajuan, memastikan status `menunggu_balasan_perusahaan` dan surat balasan sudah ada (BR-94), lalu menghitung kuota terpakai. Bila terpakai ≥ kuota, aksi wajib membawa `override_reason`; bila kosong ditolak 422 dengan pesan kuota, bila ada alasannya dicatat di audit. Penerimaan bersamaan dua pengajuan berbeda mungkin sama-sama melewati batas lunak; itu diterima karena keduanya sudah wajib beralasan atau memang di bawah kuota. Kuota default dari `settings` (BR-80); kuota yang diubah Hubin per perusahaan per periode disimpan di `company_periods.quota_override` (`quota.manage`, masuk audit).

```php
// AcceptApplication
DB::transaction(function () use ($app, $overrideReason) {
    $app = Application::lockForUpdate()->find($app->id);
    abort_unless($app->status === MenungguBalasanPerusahaan, 409);
    abort_unless($app->hasCompanyReply(), 422);                    // BR-94

    $used  = Application::sedangPkl()->forCompanyPeriod($app)->count();
    $quota = CompanyPeriod::effectiveQuota($app);                   // override Hubin atau default
    if ($used >= $quota && blank($overrideReason)) abort(422, 'kuota_penuh');

    $app->status = SedangPkl;
    $app->save();                                                  // + riwayat, audit (alasan bila override)
});
```

**Mundur (BR-06).** `MarkWithdrawn` (Kaprog): lock pengajuan, status harus `sedang_pkl`, nilai akhir belum dirilis (selain itu 422), alasan wajib. Dalam transaksi yang sama: status `withdrawn`, `supervisor_assignments.ended_at` terisi, bimbingan diarsipkan (`archived_at`). Kuota terhitung ulang otomatis karena dihitung dari status.

**Kelompok surat pengantar (BR-14).** Saat Walas menyetujui gate (`ApproveByWalas`), siswa dimasukkan ke kelompok terbuka perusahaan + periode itu. Untuk menyerialkan, Action me-lock baris `company_periods` perusahaan + periode itu (dibuat dengan `insertOrIgnore` bila belum ada), mencari kelompok terbuka, dan membuat kelompok baru bila belum ada atau sudah berisi 6 siswa. Kelompok yang sudah punya `letter_id` tertutup; siswa susulan membentuk kelompok baru. Siswa yang dibatalkan sebelum surat terbit dikeluarkan dari kelompoknya.

**Batas surat tugas pembimbing (BR-12).** `AssignSupervisor` me-lock baris `company_periods` yang sama agar dua plotting pada perusahaan itu terserialisasi. Tidak ada lagi batas jumlah siswa per guru: kuota perusahaan (default 6, batas lunak BR-02) yang menentukan berapa siswa berada di satu perusahaan, dan satu guru boleh membimbing beberapa perusahaan. Setelah itu, surat tugas lama untuk pasangan (guru, perusahaan) menjadi `digantikan` dan surat baru diterbitkan dalam transaksi yang sama (§9.2). Penggantian guru memperbarui dua pasangan (guru lama dan baru), di-lock berurutan menurut `id` pasangan agar tidak deadlock.

### 9.2 Nomor surat (BR-15, AC-15, AC-16)

`LetterNumberAllocator::next(academicYearId)` berjalan **di transaksi yang sama dengan pembuatan surat dan PDF-nya**: `SELECT … FOR UPDATE` pada baris `letter_number_sequences`, `last_number + 1`, simpan. Karena satu transaksi, rollback (termasuk kegagalan membuat PDF) tidak meninggalkan nomor bolong. Satu penghitung dipakai untuk semua jenis surat per tahun ajaran; keunikan `(academic_year_id, letter_number)` menjamin nomor tidak duplikat dan `letters.sequence_suffix` menampung akhiran bebas. Format nomor per jenis surat disimpan di `settings` (PRD BR-15, BR-80); reset per tahun ajaran dijamin kunci `(tahun_ajaran_id)`.

**Scan TTD Kepsek (BR-17, AC-16).** Sebelum mengambil nomor, Action memeriksa `settings.principal_scan_file_id`; bila kosong, penerbitan ditolak 422 dengan pesan arahan dan tidak ada nomor terpakai.

### 9.3 Aksi ganda dan idempotensi (BR-05)

Tanpa tabel kunci idempotensi umum (KT-12). Cukup dua lapis:

1. **Guard status di dalam lock**: setiap Action me-lock baris utama (`lockForUpdate`) lalu memverifikasi status asal transisi. Permintaan kedua melihat status sudah berubah dan mengembalikan 409 tanpa efek samping.
2. **Constraint unik** untuk pembuatan (BR-01, nomor surat, tautan aktif, kelompok terbuka).

Efek samping (notifikasi, email, job) selalu dikirim `afterCommit`, sehingga tidak ada notifikasi ganda atau notifikasi untuk transaksi yang di-rollback.

### 9.4 Aksi massal (BR-30, BR-72, AC-29, AC-54)

- Tiap item diproses dalam **transaksinya sendiri**; kegagalan satu item (urutan step belum terpenuhi, versi berkas berubah, dll.) tidak membatalkan yang lain. Hasil dikembalikan per item (berhasil/gagal + alasan).
- Berjalan **sinkron** sampai 200 item per permintaan [ASUMSI]; di atasnya dipecah di klien. Karena lembar pengesahan dibuat saat pertama diunduh (§11.2), TTD massal tidak membuat PDF dan tetap cepat.
- **Konfirmasi identitas** (BR-72): tanda tangan massal dan setiap TTD digital internal memerlukan `current_password` pada request, divalidasi dengan `Hash::check`; konfirmasi berlaku untuk satu aksi, bukan 3 jam. Tanpa konfirmasi, tidak ada tanda tangan yang diproses (AC-54).
- Pemilihan item dan jumlahnya dikunci di ringkasan: server menghitung ulang daftar saat eksekusi dan menolak bila berbeda dari yang dikonfirmasi.

### 9.5 Peringatan bentrok jadwal sidang (BR-77, AC-80)

Menyimpan atau menggeser satu jadwal menjalankan query bentrok (penguji yang sama atau ruang yang sama dengan waktu beririsan, indeks §6.3), mengabaikan jadwal itu sendiri. Bila ada, respons membawa daftar bentrok dan Action hanya melanjutkan bila request membawa `acknowledge_conflict = true`. Ini peringatan, bukan penghalang, sehingga tidak perlu lock lintas jadwal. Siswa pada **sesi yang sama** (tanggal, jam, ruang, dan penguji identik) adalah rekan satu panel, bukan bentrok, jadi dikecualikan dari query. Kaprog menetapkan beberapa siswa ke satu sesi sekaligus lewat tab Jadwal (`ScheduleDefenseSession`, satu transaksi, `session_order` melanjutkan urutan sesi yang ada).

### 9.6 Perhitungan nilai (BR-45, AC-39)

`GradeCalculator` memakai `Brick\Math\BigDecimal` (tersedia lewat dependensi Laravel `[VERIFIKASI]`). Nilai butir 0-100; nilai komponen = rata-rata butir bernilai; nilai akhir = Σ(nilai komponen × bobot) ÷ 100, dibulatkan `HALF_UP` ke dua desimal; perbandingan ambang memakai nilai dua desimal itu. Alokasi Waktu, kehadiran, dan catatan tidak ikut hitungan (BR-96, BR-97). Hasil disimpan dengan `DECIMAL` (mentah `DECIMAL(7,4)`, akhir `DECIMAL(5,2)`) bersama snapshot bobot dan nilai komponen (AC-39: 80 dan 90 berbobot 50:50 menjadi 85,00).

---

### 9.7 Surat tugas visitasi (BR-48, AC-43)

`IssueVisitationLetter` (Kaprog) berjalan dalam satu transaksi:

1. Memastikan guru punya penugasan aktif (`supervisor_assignments.ended_at IS NULL`) pada pengajuan milik `company_periods` perusahaan yang dituju; bila tidak, 422 (AC-43).
2. Mengisi `valid_from` (tanggal mulai) dan `valid_until` (tanggal selesai pukul 23:59:59 WIB; default `settings.visit_validity_days` = 7), mengambil nomor jenis `tugas` (§9.2), merender PDF, dan menyimpannya. Tidak ada persetujuan Hubin.

`UploadVisitationDocument` (guru pemegang surat) hanya diterima bila surat `berlaku` dan `NOW() <= valid_until`, dengan gambar ≤ 5 MB. Berkas disimpan di `files` dan dikaitkan lewat `letter_documents`. Kedaluwarsa dinilai saat dibaca, bukan oleh scheduler (§13.3).

Konvensi hari inklusif (keputusan M5): `valid_until = valid_from + (visit_validity_days - 1)` hari, pukul 23:59:59 WIB. Rentang 7 hari berarti hari mulai ikut dihitung (mis. mulai 3 Desember berakhir 9 Desember 23:59:59).

## 10. Mesin Status

### 10.1 Pengajuan

`ApplicationStatus` adalah backed enum dengan nilai persis seperti PRD §5. Metode `allowedTransitions()` memuat tabel transisi PRD. Satu Action per transisi (`SubmitApplication`, `ApproveByKaprog`, `ApproveByWalas`, `RejectByWalas`, `MarkLetterDelivered`, `AcceptApplication`, `MarkWithdrawn`, …) yang:

1. Me-lock baris, memeriksa status asal dan hak aktor (Policy).
2. Memeriksa aturan bisnis tambahan (catatan ≥ 10 karakter, surat balasan ada, BR-06).
3. Mengubah status dan menulis `application_histories` (siapa, kapan, keputusan, catatan) untuk BR-85.
4. Menulis `audit_logs`.
5. Mendispatch notifikasi `afterCommit` sesuai `config/notifications.php`.

Tes memastikan tidak ada jalur lain yang mengubah `status` (tes arsitektur: hanya kelas di `Actions\Application` yang boleh memanggil setter status). `UploadCompanyReply` bukan Action transisi: hanya menyimpan berkas dan memberi tahu Kaprog; di luar `menunggu_balasan_perusahaan` ditolak 409 dengan petunjuk (AC-70).

**Selesai** bukan status: diturunkan dari `final_grades.released_at` pada nilai berlaku (BR-47).

### 10.2 Rantai 5-TTD

- `reports.current_step` menunjuk step yang menunggu (1-5). `report_approvals` menyimpan keadaan terkini per step dan `report_approval_events` menyimpan riwayat lengkap.
- Step N hanya dapat ditandatangani bila step N-1 `approved` (BR-25).
- **Reject** di step K (catatan ≥ 10 karakter): laporan masuk `menunggu_revisi`, `current_step` tetap K. Siswa mengunggah `report_versions` v(n+1) (PDF); step K dibuka kembali, step < K tetap sah dan terikat ke versi yang ditandatanganinya (BR-26, BR-27, AC-04, AC-30).
- `signed_version_id` pada tiap approval adalah rujukan versi yang ditandatangani; QR dan halaman verifikasi membaca versi final dari approval step 5.
- **Tidak ada rollback atau reset rantai** (BR-31): tidak ada Action yang menulis mundur ke `current_step`, dan tes memastikannya.
- **Legit** = step 5 selesai → `legit_at` terisi dan notifikasi ke siswa dan Kaprog. Lembar pengesahan dibuat saat pertama diunduh dan disimpan (§11.2).

### 10.3 Status lain

`ReportStatus` mengikuti tabel status laporan di PRD §5: `menunggu_bagian_akhir`, `menunggu_unggah`, `dalam_pengesahan`, `menunggu_revisi`, `legit`. `LetterStatus`: `berlaku`, `digantikan`, `dicabut`. Tes memastikan enum dan tabel PRD identik. Status jadwal sidang, penilaian, dan tautan memakai enum masing-masing dengan pola Action yang sama.

Batas M5.3/M6.1 (keputusan M5): `MarkFinalPart` milik 5.3 membuat/memperbarui baris `reports` yang sama dan langsung mengisi `status = menunggu_unggah` + `final_part_marked_at`; 6.1 melanjutkan baris itu untuk unggahan, versi, dan status berikutnya. Tidak ada perubahan skema.

---

## 11. Dokumen, Berkas, dan QR

### 11.1 Template surat (KT-27)

Template surat dan formulir cetak adalah **view Blade di dalam kode** (`resources/views/letters/*.blade.php`), bukan data di database, sehingga tidak ada penyuntingan template lewat aplikasi (PRD BR-16). Semua nilai dinamis dicetak dengan `{{ }}` (ter-escape). Perubahan kop atau redaksi dilakukan lewat pembaruan aplikasi dan tinjauan kode. Kop memakai logo sekolah dari aset yang ditetapkan di `DESIGN.md`.

### 11.2 Pembuatan PDF (KT-15, KT-26)

- **dompdf** dipilih karena murni PHP dan ringan di server kecil; dokumen sekolah berupa teks, tabel, dan satu gambar QR. Alternatif berbasis Chromium (Browsershot) ditolak karena butuh Node + Chromium. Ditinjau ulang bila fidelitas tata letak kurang.
- Font **Liberation Serif** (metrik kompatibel dengan Times New Roman) didaftarkan di dompdf. A4 potret, hitam-putih, "Halaman X dari Y" lewat `page_text`.
- **Surat** (pengantar, tugas pembimbing, tugas visitasi, keterangan): PDF dibuat **sinkron di dalam transaksi penerbitan** (setelah nomor dan record dibuat, sebelum commit) dan disimpan di `files`. Bila pembuatan gagal, transaksi di-rollback, nomor tidak terpakai, dan pengguna melihat galat dengan tombol coba lagi. Surat berukuran kecil (maks. 10 baris tabel), sehingga durasinya ≪ 1 detik [ASUMSI, diukur saat uji beban].
- **Lembar pengesahan**: dibuat saat pertama diunduh setelah laporan `legit`, lalu disimpan. Isinya tidak berubah setelah legit (BR-31), jadi hasilnya deterministik.
- **Daftar hadir, berita acara, dan formulir penilaian** (BR-98): dibuat sesuai permintaan dan di-stream tanpa disimpan.
- **Formulir penilaian cetak**: `AssessmentFormPrinter` merender Blade dari struktur formulir (bagian, butir, opsi) dengan identitas siswa, tempat dan waktu prakerin, pimpinan industri, pembimbing sekolah dan NIP, serta nilai yang sudah masuk. NIK pimpinan industri tidak pernah diisi: selalu garis kosong (BR-99).

### 11.3 Penyimpanan berkas

- Semua berkas di **disk privat**; tidak ada symlink publik. Satu tabel `files` (uuid, disk, path, nama asli, mime, ukuran, sha256, kategori, pengunggah, relasi polimorfik).
- Path dibentuk server: `{kategori}/{yyyy}/{mm}/{uuid}.{ext}`. Nama dari pengguna hanya disimpan di kolom `original_name` dan dibersihkan saat diunduh.
- **Unduh dan pratinjau** lewat controller yang memeriksa Policy, bukan URL langsung. Berkas **selalu di-stream melalui aplikasi** (juga pada disk S3-compatible), tidak lewat tautan sementara ke bucket, sehingga PDF berasal dari origin yang sama dan dapat ditanam di halaman. PDF dikirim `Content-Type: application/pdf` dengan `Content-Disposition: inline`; berkas Word `attachment`. Header: `X-Content-Type-Options: nosniff`.
- **Validasi unggahan**: ekstensi + MIME (sisi server, `finfo`) + ukuran. Batas [ASUMSI]: bimbingan pdf/doc/docx ≤ 10 MB, laporan final **hanya PDF** ≤ 20 MB, gambar visitasi ≤ 5 MB. `upload_max_filesize`, `post_max_size`, dan `client_max_body_size` Nginx diselaraskan (≥ 25 MB).
- **Laporan final hanya PDF** (BR-73, AC-68): server memeriksa ekstensi, MIME (`finfo`), dan tanda tangan berkas (`%PDF-`). Berkas Word ditolak dengan petunjuk mengekspornya ke PDF; revisi setelah reject juga PDF (KT-25).
- **Berkas Word** hanya diterima pada bimbingan (BR-24) dan hanya diunduh dalam bentuk aslinya; tidak ada konversi atau pratinjau.
- **Hash**: SHA-256 dihitung saat unggah; `report_versions.sha256` mengikat versi yang ditandatangani (BR-27).
- **Pemindai virus**: tidak dipasang (ClamAV memakan memori besar di server kecil). Mitigasi: validasi tipe, penyimpanan privat, tidak ada eksekusi, docx hanya unduh. [ASUMSI], ditinjau bila ada ruang sumber daya.

### 11.4 QR dan verifikasi publik (BR-19, AC-17)

- Token verifikasi: 32 karakter acak, bukan nomor surat. Hanya hash-nya disimpan (`letters.verification_token_hash`, unik); token mentah hanya ada di QR dan URL `/verifikasi/{token}`.
- Halaman verifikasi publik hanya memuat nomor, status (`berlaku`, `digantikan`, `dicabut`), dan tanggal terbit; lembar pengesahan menambah daftar versi per penanda tangan (BR-27). Token tidak dikenal atau tidak valid menampilkan pesan netral yang sama tanpa data (AC-17).
- QR dibuat dengan `endroid/qr-code` (PNG, `ext-gd`) dan disematkan sebagai data URI di PDF. Rate limit 60 per menit per IP.
- **Tanda tangan digital** di sistem ini adalah catatan approval + hash versi + QR (BR-27). Ini **bukan** tanda tangan kriptografis atau sertifikat elektronik tersertifikasi; TRD dan antarmuka tidak boleh mengklaimnya demikian. [ASUMSI] ikut dikonfirmasi sekolah (PRD §12).

---

## 12. Notifikasi

### 12.1 Matriks

PRD §8 diterjemahkan menjadi `config/notifications.php`: kejadian → penerima (penanda audiens PRD), kanal (`A`, `E`), dan waktu. Satu kelas `NotifyEvent` membaca matriks sehingga kanal tidak tersebar di banyak `via()`. Action yang memanggil `NotifyEvent::dispatch()` menyelesaikan audiens menjadi pengguna karena hanya Action yang tahu subjeknya (mis. Kaprog jurusan, Walas kelas). Tes data-driven membandingkan konfigurasi dengan tabel PRD.

- **A (in-app)**: kanal `database`. **E (email)**: `mail`, queue `mail`. Tidak ada push dan tidak ada broadcast.
- Baris in-app ditulis inline di dalam `afterCommit` (satu `INSERT` per penerima pada tabel berindeks), jadi badge langsung berubah tanpa worker. Antrean `default` disiapkan untuk pekerjaan massal seperti impor siswa.
- Notifikasi dikirim `afterCommit` (§9.3).

### 12.2 Email

- **Pengiriman**: SMTP lewat queue `mail` dengan `RateLimited` job middleware (mis. 60 per menit, dapat diatur) supaya batas penyedia tidak terlewati. Email aktivasi hasil impor besar ikut antrean ini dan terkirim bertahap.
- **Development** (KT-14): pengalihan dilakukan listener `MessageSending` (setara `Mail::alwaysTo`, tetapi alamat asli masih terbaca saat event) hanya bila `APP_ENV` ∈ {`local`, `testing`, `staging`}. Semua akun seeder/dummy memakai alamat dummy berdomain sekolah (mis. `siswa001@smkn1kotabekasi.sch.id`) sehingga aturan domain tetap lolos, tetapi seluruh email fisik hanya mendarat di satu kotak masuk (`MAIL_DEV_RECIPIENT`). Subjek diberi prefiks `[to: <alamat asli>]` dan header `X-Original-To`. Di produksi pengalihan ini tidak aktif, dan aplikasi menolak boot di `production` bila `MAIL_DEV_RECIPIENT` terisi.
- **Pre-deploy**: pilih Google Workspace (SMTP relay atau akun aplikasi) atau SMTP sekolah. Syarat: domain pengirim milik sekolah dengan SPF, DKIM, dan DMARC benar (BR-51). Batas kirim harian penyedia dicek terhadap beban puncak.
- **Kegagalan**: job email yang gagal setelah percobaan ulang masuk `failed_jobs` dan terlihat lewat Pulse dan `queue:failed`; tidak ada pelacakan atau notifikasi kegagalan di dalam aplikasi (PRD v6). Hubin dapat mengirim ulang tautan secara manual.
- **Konten**: Markdown Mailable dengan terminologi baku DESIGN (§Voice). Tautan eksternal selalu lewat email dan dapat disalin manual (BR-51).

### 12.3 Badge dan pusat notifikasi

Jumlah notifikasi belum dibaca dan badge tugas dibagikan sebagai properti Inertia deferred yang dihitung pada setiap kunjungan halaman internal (query ber-indeks dan ber-scope peran, §14.2). Tidak ada pembaruan waktu nyata; angka berubah saat pengguna berpindah atau memuat ulang halaman. Daftar notifikasi, tandai dibaca, dan tautan ke objek memakai tabel `notifications` bawaan.

---

## 13. Job, Antrean, dan Scheduler

### 13.1 Antrean

| Queue      | Isi                                                     | Catatan                                                   |
| ---------- | ------------------------------------------------------- | --------------------------------------------------------- |
| `critical` | Email tautan atur/reset password, OTP, tautan eksternal | Prioritas tertinggi; harus terkirim dalam hitungan detik  |
| `default`  | Job massal (impor siswa, ekspor)                        | Notifikasi in-app ditulis inline di `afterCommit` (§12.1) |
| `mail`     | Email notifikasi biasa dan aktivasi massal              | `RateLimited` (§12.2)                                     |

Satu worker: `queue:work --queue=critical,default,mail --max-time=3600 --tries=3`, di bawah Supervisor dan direstart saat deploy (`queue:restart`). Development memakai driver `database`; pre-deploy Redis (KT-02). Semua job **idempoten** dan memakai `afterCommit`. PDF dan ekspor tidak memakai antrean (KT-26).

### 13.2 Aturan job

- `ShouldBeUnique` untuk job yang tidak boleh berjalan paralel (impor per periode).
- Job menerima ID, bukan model serial; memuat ulang model dan memeriksa status sebelum bekerja (status mungkin sudah berubah).
- Tidak ada logika bisnis di job selain memanggil Action/Service yang sama dengan jalur sinkron.

### 13.3 Scheduler

Semua jadwal memakai zona `Asia/Jakarta`; cron `* * * * * php artisan schedule:run`. Pengingat mencegah kiriman ganda dengan kolom `last_reminded_at` pada subjeknya (§6.4), diperiksa dan diperbarui dalam satu `UPDATE … WHERE last_reminded_at < ?`.

| Tugas                                                                                                     | Frekuensi    | Sumber PRD      |
| --------------------------------------------------------------------------------------------------------- | ------------ | --------------- |
| Guru belum merespons bimbingan 3 hari kerja                                                               | Harian 07.00 | BR-22(a)        |
| Pengingat penanda tangan eksternal (3 hari kerja, lalu tiap 3 hari kerja) + daftar "step eksternal macet" | Harian 07.00 | BR-22(b)        |
| Jendela penilaian industri terbuka; pengingat harian mulai H-7 bila tautan belum dibuat                   | Harian 07.00 | BR-42, BR-22(c) |
| Pengajuan/laporan macet > X hari kerja → Kaprog                                                           | Harian 07.00 | BR-22(d), M3    |
| Backup database dan berkas                                                                                | Harian 02.00 | §18.3           |
| Pembersihan: sesi kedaluwarsa, `queue:prune-failed`, `queue:prune-batches`, `pulse:purge`                 | Harian 03.00 |                 |

Validitas tidak boleh bergantung pada scheduler: setiap pengecekan (tautan, masa berlaku visitasi) membandingkan waktu saat dibaca; job hanya mengirim notifikasi.

### 13.4 Hari kerja (KT-16)

`BusinessDays` (`addBusinessDays`, `diffInBusinessDays`, `isBusinessDay`) menghitung Senin-Jumat tanpa libur nasional, sesuai PRD (di luar lingkup). Satu-satunya sumber untuk ambang macet dan pengingat. Diuji dengan kasus akhir pekan dan pergantian bulan/tahun.

---

## 14. Daftar, Dashboard, dan Metrik

### 14.1 Pencarian pada daftar (BR-82, AC-59)

- Kotak cari pada tiap daftar mengirim parameter `q` lewat Inertia (partial reload); tidak ada layanan atau endpoint pencarian global (KT-17). Server mencari awalan pada nama siswa, NIS, nama perusahaan, dan nomor surat, dan `LIKE` penuh pada nama; cukup untuk ±1.752 siswa.
- **Cakupan peran wajib**: query daftar selalu melewati scope `visibleTo($user, $role)` sebelum filter `q`. Hasil di luar cakupan tidak pernah dikembalikan, juga bukan sebagai jumlah.
- Minimal 2 karakter dan jeda ketik di klien; rate limit 60 per menit per pengguna.

### 14.2 Dashboard dan badge tugas

- Badge, kartu tugas, dan kartu metrik dihitung dengan query ber-indeks dan scope peran, tanpa cache awal. Bila p95 melampaui target (§18), ditambah cache 30 detik per pengguna.
- Daftar "macet" dan "step eksternal macet" memakai `BusinessDays` (§13.4) dan nilai X dari `settings`.

### 14.3 Metrik M3 dan M6

M3 (jumlah macet) dan M6 (jumlah pengajuan dan laporan per status) adalah `COUNT … GROUP BY` ber-indeks (§6.3), tanpa tabel agregat dan tanpa median.

---

## 15. Impor dan Ekspor

### 15.1 Impor (BR-53, AC-12, AC-72)

- `maatwebsite/excel` dengan `WithChunkReading`, `WithValidation`, `SkipsOnFailure`, dijalankan sebagai job queue `default` dan hasilnya ditulis ke `imports` (baris masuk, baris gagal beserta alasan) yang dibaca layar.
- **Upsert berdasarkan NIS**: baris dengan NIS yang sudah ada memperbarui data siswa (termasuk kelas); baris baru membuat `users` + `students` tanpa password (§7.1). Impor ulang menggantikan kenaikan kelas, arsip, dan impor historis (PRD BR-53).
- Satu transaksi **per chunk**, bukan per file: impor boleh sebagian (berbeda dengan ekspor). File 100 baris dengan 3 baris tidak valid menghasilkan 97 baris masuk dan 3 baris dilaporkan (AC-12).
- Email tautan atur password dikirim lewat queue `mail` ber-rate-limit (§12.2), bukan dalam job impor.
- Berkas impor disimpan sebagai `files`.

### 15.2 Ekspor akreditasi (BR-61, AC-44)

- Hanya Hubin. Ekspor berjalan **sinkron di dalam request**: `maatwebsite/excel` menulis ke path sementara dengan `FromQuery` dan `chunkById` untuk menjaga memori, lalu berkas dikirim sebagai unduhan dan dihapus setelahnya. Tidak ada queue, tabel ekspor, atau penyimpanan 30 hari.
- Kegagalan di tengah jalan melempar galat 500 sebelum respons unduhan dimulai, sehingga tidak ada berkas parsial yang terunduh (AC-44). Pengguna mengulang ekspor.
- Batas waktu eksekusi untuk rute ini dinaikkan (mis. 120 detik) [ASUMSI]. Bila ekspor satu periode melewati ±10 detik pada uji beban, dipindah ke queue di versi berikutnya.
- Kolom default sesuai PRD BR-61 [ASUMSI].

---

## 16. Integrasi Frontend

Pilihan library, komponen, token, font, dan gerak ada di `DESIGN.md`. Bagian ini hanya memuat kontrak dengan sisi server dan anggaran teknis.

### 16.1 Pola halaman

- Halaman Inertia di `resources/js/pages/<modul>/…`; satu layout per permukaan (`InternalLayout`, `PublicLayout`, `ExternalLayout`).
- Rute bertipe lewat **Wayfinder**; tidak ada URL yang ditulis manual di komponen.
- Data besar memakai `Inertia::defer`/partial reload dan **paginasi server 15-25 baris per halaman** (FAQ publik 7-10 item, PRD BR-62 dan DESIGN). Daftar tidak pernah memuat seluruh tabel.
- Tipe TypeScript untuk properti halaman ditulis manual di `resources/js/types` dari bentuk Resource; tidak ada paket generator tipe tambahan.
- `sidebar-01` berubah menjadi burger menu di bawah 1024px (DESIGN, Navigasi responsif): konstanta breakpoint pada hook sidebar bawaan shadcn diubah dari 768px ke 1024px, dan `BottomNav` hanya dirender untuk peran Siswa.

### 16.2 Form, galat, dan draf

- `useForm` Inertia untuk semua form; galat 422 dikaitkan ke kolom (perilaku fokus di DESIGN).
- **Draf**: pengajuan punya status `draft` di server. Isian lain yang panjang memakai `useRemember` (state riwayat Inertia, terenkripsi lewat `encryptHistory`). **`localStorage` tidak dipakai untuk isian pengguna**, supaya tidak tertinggal di perangkat bersama.
- Peringatan sesi tidak me-reload halaman sehingga isian tidak hilang (§7.3). Tombol kirim dinonaktifkan selama request, sejalan dengan §9.3.

### 16.3 Anggaran dan pemuatan

- JavaScript awal halaman internal ≤ 200 KB gzip [ASUMSI]. Pustaka yang hanya dipakai halaman tertentu (animasi dan gulir halus halaman publik, pemilih tanggal) diimpor dinamis dan tidak masuk bundel awal.
- Berkas PDF disajikan sebagai respons same-origin (§11.3) agar dapat ditanam; `SecurityHeaders` mengizinkan itu (§17.1).
- Aplikasi tidak dibuat offline-first dan tidak memakai service worker. Request yang gagal karena jaringan ditangani klien dengan pesan dan tombol coba lagi tanpa menghapus isian.

### 16.4 Pemeriksaan kualitas frontend

`eslint-plugin-jsx-a11y`; tes axe (`@axe-core/playwright`) pada halaman utama tiap peran di viewport 360px; linter token DESIGN (`npx @google/design.md lint`) dan kontras dijalankan di CI; `lang="id"`.

**Ditunda (M1):** harness Playwright + axe belum dipasang. Verifikasi gerbang M1 memakai REA screen capture 360px/1280px dan pemeriksaan browser manual; `tests/Browser/RoleMenuTest.php` sementara digantikan tes Pest properti menu (`tests/Feature/Notifications/RoleMenuTest.php`). Harness browser masuk bersama halaman peran yang nyata di M2, sebelum alur kritis pertama diuji end-to-end.

---

## 17. Keamanan dan Privasi

### 17.1 Header dan CSP

Middleware `SecurityHeaders`: `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` minimal, `frame-ancestors 'self'` dan `X-Frame-Options: SAMEORIGIN` (bukan `'none'`, karena PDF aplikasi sendiri ditanam di halaman). **CSP** diterapkan pertama kali dalam mode `report-only`, lalu ditegakkan setelah pelanggaran dibersihkan; `connect-src 'self'`, `script-src` memakai nonce untuk skrip Vite/Inertia `[VERIFIKASI]`.

### 17.2 Cookie dan CSRF

Cookie sesi `Secure`, `HttpOnly`, `SameSite=Lax` (produksi). CSRF memakai mekanisme Inertia/Laravel bawaan (cookie XSRF). Portal eksternal memakai cookie sesi terpisah.

### 17.3 Rate limit

| Titik                                     | Batas                                       |
| ----------------------------------------- | ------------------------------------------- |
| Login                                     | 5/menit per (email + IP)                    |
| Tautan atur/reset password                | 3/jam per email                             |
| Verifikasi OTP eksternal                  | 3 percobaan per tantangan + 10/menit per IP |
| Verifikasi QR publik                      | 60/menit per IP                             |
| Pencarian daftar dan pencarian perusahaan | 60/menit per pengguna                       |
| Unggah berkas                             | 20/menit per pengguna                       |

Respons 429 memakai pesan Indonesia dan waktu tunggu.

### 17.4 Masukan dan keluaran

- Semua keluaran React di-escape secara bawaan; `dangerouslySetInnerHTML` dilarang kecuali lewat satu komponen yang menerima HTML hasil sanitasi server (aturan ESLint).
- **FAQ** ditulis sebagai Markdown dan dirender server dengan `Str::markdown($teks, ['html_input' => 'strip', 'allow_unsafe_links' => false])`.
- **Template surat** ada di kode dan hanya mencetak nilai ter-escape (§11.1); tidak ada HTML dari pengguna yang dirender di PDF selain lewat escape.
- Query selalu lewat Eloquent/query builder berparameter; `DB::raw` dibatasi dan diperiksa di tinjauan kode.
- Mass assignment dikendalikan lewat `$fillable` eksplisit dan `FormRequest::validated()`.

### 17.5 Privasi dan retensi (BR-55)

- Banyak data siswa di bawah umur: kolom dibatasi ke yang perlu. **NIK tidak disimpan** (siswa maupun pimpinan industri); data pribadi tambahan hanya NISN, nomor absen, alamat, dan nomor HP siswa serta NIP guru (BR-99), dengan pembatasan tampilan di §7.4.
- **Retensi**: sampai sekolah mengonfirmasi kebijakan (termasuk UU PDP), semua data disimpan. Skema mendukung penghapusan/anonimisasi per tahun ajaran, tetapi job retensi dipasang **nonaktif** di balik flag `settings.retention_enabled = false` dan tidak boleh dinyalakan sebelum konfirmasi tertulis. Ini juga syarat sebelum data siswa asli masuk produksi.
- Data seeder/dummy tidak boleh memakai data siswa nyata. Basis data development tidak boleh diisi salinan produksi tanpa anonimisasi.
- Enkripsi saat diam: snapshot Lightsail dan bucket S3-compatible dengan enkripsi sisi server aktif. Rahasia (kunci aplikasi, kredensial) hanya di `.env` server dengan izin file terbatas; tidak ada di repositori.

### 17.6 Akun database

Dua pengguna MySQL: `sim_app` (hak DML; pada `audit_logs` hanya `INSERT, SELECT`) dan `sim_migrate` (hak DDL, dipakai hanya saat deploy lewat koneksi `migrate` terpisah: `php artisan migrate --database=migrate`). Tidak ada akses MySQL dari luar server; port 3306 tertutup pada firewall Lightsail.

### 17.7 Kebersihan log

OTP, token tautan, password, dan isi dokumen **tidak pernah** dicatat ke log, audit, atau Sentry. Satu-satunya pengecualian adalah tautan atur password di `storage/logs` pada `APP_ENV=local` (§7.1). Sentry bila dipakai dengan `send_default_pii = false` dan scrubber untuk email dan NIS.

### 17.8 Rantai pasok

`composer.lock` dan `package-lock.json` dikomit; `composer audit` dan `npm audit` berjalan di `ci:check`; pembaruan dependensi lewat PR dengan tes hijau; paket tidak dipasang tanpa alasan kebutuhan PRD (KT-08).

---

## 18. Performa, Ketersediaan, Backup, dan Pemulihan

### 18.1 Target (disetujui)

| Metrik                                                                     | Target                                                   |
| -------------------------------------------------------------------------- | -------------------------------------------------------- |
| LCP halaman utama di 4G (profil jaringan lambat, Android menengah, Chrome) | ≤ 2,5 detik                                              |
| p95 waktu respons server, halaman biasa                                    | ≤ 500 ms                                                 |
| Penerbitan satu surat (termasuk PDF)                                       | ≤ 2 detik [ASUMSI]                                       |
| Bulk TTD 50 laporan                                                        | ≤ 10 detik [ASUMSI]                                      |
| Ekspor akreditasi satu periode                                             | ≤ 30 detik [ASUMSI]                                      |
| JavaScript awal halaman internal (gzip)                                    | ≤ 200 KB [ASUMSI]                                        |
| Ketersediaan                                                               | Jam kerja sekolah (PRD §9); pemeliharaan di luar jam itu |
| RPO                                                                        | ≤ 24 jam                                                 |
| RTO                                                                        | ≤ 4 jam                                                  |

### 18.2 Beban puncak dan uji beban

Dua skenario puncak dari PRD §9: **pengajuan massal** (mis. 500 siswa mengirim dalam 10 menit) dan **TTD massal Kepsek** (≥ 200 laporan). Diuji dengan k6 pada pre-deploy terhadap instans yang setara produksi; dilaporkan p95 dan tingkat galat. Pemantauan Pulse dan log query lambat (ambang 500 ms) dipakai untuk menemukan N+1 dan indeks yang kurang. `Model::preventLazyLoading()` dan `Model::shouldBeStrict()` aktif di luar produksi. Ikut diukur: durasi penerbitan surat dan ekspor yang dibuat sinkron (§11.2, §15.2).

### 18.3 Backup dan pemulihan (KT-20, KT-30)

- **Lapis 1**: snapshot otomatis harian Lightsail (retensi 7 hari). `[VERIFIKASI]` ketersediaan dan batas pada paket yang dipakai.
- **Lapis 2**: `spatie/laravel-backup` harian 02.00: dump MySQL + berkas privat ke bucket S3-compatible terpisah, retensi 14 hari harian + 8 mingguan. Kegagalan backup dikirim paket ini sebagai email ke pengelola server (`backup.notifications.mail.to`), di luar fitur aplikasi.
- **Pemulihan dilakukan di luar aplikasi** lewat runbook SSH oleh pengelola server; tidak ada layar, role, atau tabel pemulihan. Runbook (disimpan di `docs/runbook-pemulihan.md` dan diuji):
    1. Pilih backup dan catat waktunya; umumkan bahwa data setelah waktu itu akan hilang.
    2. `php artisan down`, hentikan worker.
    3. Buat dump pra-pemulihan; bila gagal, berhenti.
    4. Pulihkan dump MySQL dan berkas dari backup terpilih.
    5. Periksa versi skema (`migrate:status`), jumlah baris tabel inti, dan login uji.
    6. Kosongkan `sessions` (semua pengguna harus login ulang), cache, dan antrean.
    7. `php artisan up`, jalankan worker, catat kejadian.
       Tautan eksternal yang dikirim setelah waktu backup tidak ada lagi di database dan menampilkan pesan netral (BR-50).
- **Uji pemulihan** ke instans uji dilakukan berkala (mis. per semester); backup yang tidak pernah diuji dianggap belum ada. Uji pertama adalah syarat pre-deploy (§21.4).

---

## 19. Observabilitas dan Audit

### 19.1 Pemantauan

- **Laravel Pulse**: respons lambat, query lambat, job, pengecualian. Akses dibatasi Gate `viewPulse` ke daftar email pengelola di `.env` [ASUMSI], bukan peran aplikasi. `/up` (health bawaan) dipantau pemantau uptime eksternal.
- Log `daily` 14 hari, format terstruktur; tingkat `warning` ke atas dikirim ke Sentry bila dipakai (§17.7).
- Antrean: `queue:monitor` dengan ambang; kegagalan job terlihat di Pulse dan `queue:failed`.
- Peringatan sumber daya server (CPU, memori, disk) lewat alarm metrik Lightsail.

### 19.2 Audit log (KT-21)

- Tabel `audit_logs` kustom, **append-only**: aplikasi hanya punya `INSERT, SELECT` (§17.6).
- Ditulis lewat `AuditLogger` **di dalam transaksi aksi yang sama** (rollback aksi ikut menghapus audit) memuat: pelaku (atau `console`), peran aktif, aksi, subjek, nilai lama/baru (hanya kolom relevan), alasan (bila wajib), IP, user agent.
- Wajib diaudit (turunan PRD): perubahan Pengaturan dan unggah scan TTD Kepsek (BR-80, BR-17), merge perusahaan (BR-54), override kuota (BR-02), tandai mundur (BR-06), fallback TTD (BR-29), pengecualian penandatangan ganda (BR-28), penerbitan ulang atau pencabutan tautan, penugasan staf dan pengganti sementara (BR-81), penggantian guru (BR-13), pembatalan dan terbit ulang surat (BR-14, BR-12), buka kunci nilai (BR-37), finalisasi dan rilis nilai, publikasi dan penguncian formulir dan Skema, impor, ekspor, pembuatan akun Hubin lewat artisan.
- Hanya Hubin melihat audit log (BR-55). Siswa dan pihak terkait melihat **riwayat tindakan** yang berbeda (BR-85, `application_histories`).

---

## 20. Pengujian

### 20.1 Piramida

| Lapis      | Alat                                             | Isi                                                                                                                                                  |
| ---------- | ------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| Unit       | Pest                                             | `BusinessDays`, `GradeCalculator`, enum transisi, penentu cakupan, `LetterRenderer`                                                                  |
| Fitur      | Pest + MySQL                                     | Setiap AC; otorisasi per peran dan cakupan; Action end-to-end                                                                                        |
| Konkurensi | Pest (grup `concurrency`)                        | AC-15, BR-05, BR-49, kelompok surat pengantar, batas surat tugas                                                                                     |
| Arsitektur | Pest `arch()`                                    | Larangan setter status di luar Action, tidak ada `DB::raw` tanpa izin, enum sinkron dengan migrasi, tidak ada jalur tulis ke formulir/Skema terkunci |
| Browser    | Playwright                                       | Alur kritis di viewport 360px dan desktop; axe                                                                                                       |
| Statis     | Larastan, Pint, `vp check`, `tsc`, linter DESIGN | Bagian dari `ci:check`                                                                                                                               |

### 20.2 Pelacakan AC (KT-22)

Setiap tes memuat ID dalam nama atau grup (mis. `it('AC-15: ...')->group('AC-15')`). Perintah `app:ac-coverage` membaca definisi AC (baris berpola `- AC-xx (BR-xx)` atau `- AC-xx (§x)`) dari §6 `docs/PRD.md` **dan §2.2 `docs/TRD.md`**, dan **gagal** bila ada AC tanpa tes. ID yang hanya disebut di riwayat perubahan (PRD §11) tidak dihitung. Perintah ini ikut `ci:check`, sehingga "semua tes lolos" juga berarti "semua AC tercakup". Nomor AC tidak harus berurutan; ID yang dihapus tidak dipakai ulang.

### 20.3 Tes konkurensi

Tes konkurensi memakai MySQL sungguhan (bukan SQLite) dan dua proses/koneksi nyata (facade `Concurrency` driver proses atau dua koneksi PDO). Karena `RefreshDatabase` membungkus transaksi dan menyembunyikan lock, grup ini memakai `DatabaseMigrations`/pembersihan eksplisit. Skenario minimum: dua penerbitan surat bersamaan (AC-15), dua klik submit atau approval (BR-05), dua penerimaan atas pengajuan yang sama (satu berhasil, satu 409), penerbitan ulang tautan bersamaan (BR-49), dua siswa lolos gate bersamaan saat kelompok berisi 5 (satu masuk kelompok itu, satu membentuk kelompok baru, BR-14), dan dua plotting bersamaan pada perusahaan yang sama (keduanya berhasil, surat tugas kedua menggantikan yang pertama, AC-74).

### 20.4 Data uji

Seeder `Dev` (hanya `local`, ditolak di produksi): tahun ajaran, 3 jurusan, kelas, ±100 siswa dummy (`siswa001@smkn1kotabekasi.sch.id`, dst.), guru, Walas, Kaprog, Hubin, Kepsek, perusahaan, serta beberapa pengajuan di tiap status agar uji manual dapat dimulai dari titik mana pun. Seeder `Base` (peran, permission, pengaturan awal, serta **template formulir penilaian RPL dan DKV** sesuai formulir sekolah) aman untuk produksi.

### 20.5 Gerbang `composer ci:check`

Skrip komposer tunggal yang gagal bila salah satu langkah gagal [ASUMSI]: Pint `--test` → Larastan → `vp check` (lint + format) + `tsc --noEmit` → linter DESIGN (`npx @google/design.md lint docs/DESIGN.md`) → `composer audit` + `npm audit` → Pest (seluruh grup) → `app:ac-coverage` → `npm run build`. Sebelum langkah statis, `php artisan wayfinder:generate` dijalankan karena keluaran `resources/js/actions` dan `resources/js/routes` tidak di-commit. Dijalankan juga di CI (GitHub Actions dengan layanan MySQL). Isi skrip dapat disesuaikan, tetapi tidak boleh dikurangi tanpa mengubah dokumen ini.

**Keputusan lint frontend (30 November 2026).** Starter kit resmi Laravel React memakai Vite+ dan `vp check` (gabungan lint + format). TRD ini memakai `vp check` sebagai pengganti pasangan ESLint + Prettier, sehingga tidak ada `eslint.config.js`/`.prettierrc` terpisah; `tsc --noEmit` tetap dijalankan sendiri lewat `npm run types:check`. Alasan: mengurangi dua konfigurasi paralel yang dapat menyimpang dari aturan Vite+.

**Keputusan audit dan linter DESIGN (30 November 2026).** `composer audit` dijalankan dengan `--abandoned=report`: paket transitif dari `laravel-lang/lang` (`laravel-lang/locales` → `dragon-code/contracts`, `dragon-code/support`, `laravel-lang/native-currency-names`) sudah ditandai abandoned oleh penulisnya, sementara TRD §4 tetap mengunci `laravel-lang/lang`. Advisory keamanan tetap menggagalkan gerbang; status abandoned hanya dilaporkan. Linter DESIGN dijalankan lewat `npx --yes --package @google/design.md@0.4.0 designmd lint docs/DESIGN.md`, bukan `devDependencies`, agar dependensi transitifnya (`zod`) tidak masuk `npm audit`.

---

## 21. Lingkungan dan Deployment

### 21.1 Lingkungan

| Aspek      | Development (`local`)                                                       | Produksi (Lightsail)                               |
| ---------- | --------------------------------------------------------------------------- | -------------------------------------------------- |
| Basis data | MySQL lokal                                                                 | MySQL 8.4 di instans yang sama                     |
| Sesi       | `database`                                                                  | `database` (KT-07)                                 |
| Antrean    | `database`                                                                  | Redis                                              |
| Cache      | `database`                                                                  | Redis                                              |
| Berkas     | Disk lokal privat                                                           | S3-compatible (AWS S3 atau Cloudflare R2)          |
| Email      | Driver `log` atau SMTP biasa + `Mail::alwaysTo` ke satu kotak masuk (KT-14) | Google Workspace atau SMTP sekolah; SPF/DKIM/DMARC |
| Seeder     | `Base` + `Dev`                                                              | Hanya `Base`                                       |
| Debug      | Aktif                                                                       | Nonaktif                                           |

### 21.2 Server

Lightsail dengan Ubuntu LTS, Nginx, PHP-FPM 8.4 (ekstensi: `gd`, `intl`, `mbstring`, `pdo_mysql`, `redis`, `zip`, `bcmath`), MySQL 8.4, Redis, Supervisor, Certbot (Let's Encrypt). Cloudflare di depan bersifat opsional. **Ukuran instans**: minimal 1 GB RAM dengan swap, 2 GB disarankan (PHP-FPM, MySQL, Redis, dan satu worker berbagi satu mesin; tanpa Reverb, LibreOffice, dan worker tambahan beban memori jauh lebih kecil). `[VERIFIKASI]` syarat dan batas free trial Lightsail.

Firewall Lightsail: 80 dan 443 terbuka; 22 dibatasi ke IP admin; 3306 dan 6379 tertutup. Login SSH hanya dengan kunci. IP statis ditautkan ke instans.

Proses Supervisor: satu worker `queue:work` (§13.1). Nginx: `client_max_body_size 25m`, kompresi gzip/brotli untuk aset, cache panjang untuk aset Vite ber-hash.

### 21.3 Prosedur rilis

1. Pastikan gerbang pre-deploy lolos (§21.4).
2. `php artisan down` pada jam sepi bila ada migrasi berisiko.
3. Tarik rilis; `composer install --no-dev --optimize-autoloader`; aset hasil build dari CI dipakai (build tidak dijalankan di server).
4. `php artisan migrate --force --database=migrate` (pengguna `sim_migrate`).
5. `php artisan optimize`, `queue:restart`.
6. `php artisan up`; cek `/up`, login uji, dan satu alur ringan.
7. Rollback = kembali ke rilis sebelumnya + pemulihan basis data lewat runbook (§18.3) bila migrasi tidak dapat dibalik (migrasi destruktif dilarang tanpa langkah balik yang diuji).

### 21.4 Gerbang pre-deploy

Deploy ke produksi baru dilakukan setelah aplikasi selesai 100%. Seluruhnya harus terpenuhi:

1. Uji manual per peran dan per alur selesai tanpa temuan terbuka (daftar uji dibuat dari AC dan §7 PRD).
2. Semua tes otomatis hijau, `composer ci:check` lolos.
3. Beralih konfigurasi ke Redis dan S3-compatible, dengan tes ulang unggah/unduh, antrean, dan PDF.
4. Penyedia email produksi dipilih, SPF/DKIM/DMARC diverifikasi, `MAIL_DEV_RECIPIENT` dikosongkan.
5. Uji beban k6 dua skenario puncak (§18.2) memenuhi target, termasuk durasi penerbitan surat dan ekspor.
6. Backup berjalan dan **runbook pemulihan berhasil diuji** sekali (§18.3).
7. CSP ditegakkan; header keamanan diperiksa.
8. Konfirmasi sekolah atas butir "Sebelum go-live" di PRD §12, dan konfirmasi retensi/privasi **sebelum data siswa asli masuk** (§17.5).
9. Uji manual PDF di perangkat nyata: tampil di dalam halaman di desktop dan terbuka lewat penampil bawaan di Chrome Android (perilaku fallback ada di `DESIGN.md`), termasuk header di §11.3 dan §17.1.
10. Kemiripan tata letak surat pengantar dan formulir penilaian cetak dengan contoh asli sekolah diperiksa (§11.2).

---

## 22. Risiko, Keputusan Terbuka, dan Daftar Keputusan Teknis

### 22.1 Risiko dan keputusan terbuka

| ID   | Risiko / pertanyaan                                                                           | Dampak                                                                            | Usulan                                                                                                                           |
| ---- | --------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| R-02 | Ukuran dan batas free trial Lightsail belum diverifikasi                                      | Performa, memori MySQL + PHP-FPM + worker                                         | Minimal 1 GB + swap, 2 GB disarankan; uji beban pre-deploy                                                                       |
| R-05 | Pemulihan manual lewat runbook bergantung pada pengelola server                               | RTO 4 jam terlewat bila pengelola tidak tersedia                                  | Runbook tertulis dan diuji; lebih dari satu orang tahu prosedurnya                                                               |
| R-06 | Kegagalan email tidak dilacak di aplikasi                                                     | Tautan tidak sampai tanpa ada yang tahu                                           | Hubin dapat mengirim ulang tautan; pantau `failed_jobs` lewat Pulse; tambah pelacakan bila penyedia produksi menyediakan webhook |
| R-07 | Retensi/privasi belum dikonfirmasi sekolah                                                    | Tidak boleh data asli masuk produksi                                              | Gerbang §21.4 butir 8; job retensi nonaktif                                                                                      |
| R-08 | Versi paket (Laravel 13, Inertia, Fortify) sudah diverifikasi (versi terpasang dicatat di §4) | Fitur seperti `encryptHistory` atau broker password kedua mungkin berbeda         | Periksa saat instalasi; catat selisih di dokumen ini                                                                             |
| R-09 | Tanpa pemindai virus                                                                          | Berkas berbahaya terunggah                                                        | Mitigasi §11.3; tinjau bila sumber daya cukup                                                                                    |
| R-12 | PDF dibuat sinkron di dalam request                                                           | Penerbitan lambat di server kecil; lock nomor surat bertahan selama pembuatan PDF | Surat kecil; ukur di uji beban; bila lambat, buat PDF setelah commit dan beri status "sedang disiapkan"                          |
| R-13 | Fidelitas dompdf terhadap contoh surat dan formulir sekolah                                   | Tata letak tidak persis sama                                                      | Periksa dengan contoh asli (§21.4 butir 10); evaluasi alternatif bila kurang                                                     |
| R-14 | Ekspor sinkron untuk periode besar                                                            | Batas waktu request                                                               | Ukur; pindah ke queue bila melewati ±10 detik                                                                                    |
| R-15 | Kuota lunak memungkinkan dua penerimaan bersamaan melewati batas                              | Kelebihan kuota tipis                                                             | Diterima: tiap penerimaan di atas kuota wajib beralasan dan tercatat                                                             |
| R-16 | Email aktivasi massal setelah impor                                                           | Batas kirim penyedia, keterlambatan                                               | Antrean `mail` ber-rate-limit; kirim bertahap                                                                                    |

### 22.2 Daftar keputusan teknis

| ID     | Keputusan                                                                                                                                          | Bagian           |
| ------ | -------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------- |
| KT-01  | Invarian dijaga MySQL, bukan Redis/antrean                                                                                                         | §1, §3.3         |
| KT-02  | Driver antrean/cache/disk/email hanya lewat konfigurasi                                                                                            | §3.3             |
| KT-03  | Monolit modular                                                                                                                                    | §3.3             |
| KT-04  | Inertia satu-satunya kontrak; JSON hanya pencarian perusahaan dan perpanjangan sesi                                                                | §3.3             |
| KT-05  | `Asia/Jakarta`, `DATETIME`, sesi MySQL +07:00                                                                                                      | §3.3             |
| KT-06  | Locale `id`, `laravel-lang/lang`                                                                                                                   | §3.3             |
| KT-07  | Sesi di MySQL di semua lingkungan                                                                                                                  | §4               |
| KT-08  | Paket yang sengaja tidak dipakai                                                                                                                   | §4               |
| KT-12  | Tanpa tabel kunci idempotensi umum                                                                                                                 | §9.3             |
| KT-14  | `Mail::alwaysTo` di luar produksi; domain sekolah untuk akun dummy                                                                                 | §12.2            |
| KT-15  | dompdf + Liberation Serif                                                                                                                          | §11.2            |
| KT-16  | `BusinessDays` Senin-Jumat                                                                                                                         | §13.4            |
| KT-17  | Pencarian awalan per daftar, tanpa Scout dan tanpa pencarian global                                                                                | §14.1            |
| KT-20  | Backup dua lapis (snapshot + `spatie/laravel-backup`)                                                                                              | §18.3            |
| KT-21  | Audit log kustom, append-only, ditulis dalam transaksi aksi                                                                                        | §19.2            |
| KT-22  | `app:ac-coverage` memastikan setiap AC punya tes (PRD dan §2.2)                                                                                    | §20.2            |
| KT-25  | Laporan final hanya PDF, divalidasi server; tanda tangan terikat ke hash PDF itu                                                                   | §11.3            |
| KT-26  | PDF dan ekspor sinkron; satu worker antrean; tanpa WebSocket, konverter dokumen, atau worker khusus                                                | §1, §11.2, §15.2 |
| KT-27  | Template surat dan formulir cetak adalah view Blade di kode, bukan data di database                                                                | §11.1            |
| KT-28  | Batas idle sesi = `SESSION_LIFETIME` (60 menit), satu nilai, tanpa middleware penegak                                                              | §7.3             |
| KT-29  | Satu mekanisme tautan + OTP email untuk semua pihak eksternal                                                                                      | §8               |
| KkT-30 | Pemulihan data lewat runbook SSH, tanpa fitur di aplikasi                                                                                          | §18.3            |
| KT-31  | Kuota adalah batas lunak (hitung `sedang_pkl` + override beralasan); lock baris `company_periods` hanya untuk kelompok surat dan batas surat tugas | §9.1             |

**ID yang dihapus dan tidak dipakai ulang**: KT-09 (request pasif), KT-10 (perangkat baru), KT-11 (slot kuota), KT-13 (template surat di database), KT-18 (metrik median), KT-19 (gerak frontend, pindah ke DESIGN), KT-23 (pratinjau Word), KT-24 (pemulihan dari UI); R-01, R-03, R-04, R-10, R-11.

### 22.3 Keselarasan dengan dokumen lain

- **`PRD.md` v6**: TRD ini mengacu ke BR/AC v6. Kebutuhan sistem yang dipindahkan dari PRD ada di §2.2.
- **`DESIGN.md`**: memuat library frontend, komponen, dan tampilan halaman. Perilaku fallback pratinjau PDF (`navigator.pdfViewerEnabled`) ada di sana; sisi server-nya di §11.3 dan §17.1.
- **`schema.sql`** (berikutnya) memuat perubahan §6.4 dan menghapus tabel yang sudah dibuang.

---

## 23. Riwayat Perubahan

### v2.0 (sinkron dengan PRD v6 dan DESIGN v6)

- **Cakupan**: TRD hanya memuat kebutuhan sistem. Bagian Frontend lama dipersempit menjadi kontrak server dan anggaran (§16); library, tema, shadcn, font, dan gerak dipindah ke `DESIGN.md`.
- **Disederhanakan**: tanpa Reverb, Echo, Web Push, Scout, LibreOffice, HTMLPurifier, dan worker `conversions`, `maintenance`, `documents`, `exports`; PDF dan ekspor sinkron (KT-26); template surat di kode (KT-27); sesi idle = `SESSION_LIFETIME` (KT-28); satu mekanisme OTP eksternal (KT-29); pemulihan lewat runbook (KT-30).
- **Kuota**: dari slot empat keadaan dengan lock menjadi batas lunak berbasis hitungan (§9.1, KT-31). Ditambah kelompok surat pengantar (maks. 6) dan batas surat tugas (maks. 10) yang dijaga lock.
- **Dipindahkan dari PRD**: BR-05, BR-33, BR-50, BR-63, BR-64, BR-66, BR-69, serta bagian sistem BR-15, BR-61, BR-82, beserta AC-11, 15, 44, 47-51, 59, 81 (§2.2).
- **Penilaian**: Formulir Penilaian dapat dikonfigurasi dengan lima tabel, template RPL dan DKV di-seed, nilai 0-100 tanpa normalisasi (§6.4, §9.6, §11.2).
- **Dibuang**: Plt, delegasi, session_meta, perangkat baru dan "bukan saya", PIN penguji, scope_date, surat tertahan, cascade jadwal, metrik median, tabel log pengingat (diganti `last_reminded_at`), `restore_runs`, `backup_runs`, `mail_failures`, `exports`, dan `uncompromised` pada password.
- **Keamanan**: `frame-ancestors 'self'` agar PDF aplikasi dapat ditanam; berkas selalu di-stream melalui aplikasi (§11.3, §17.1).
