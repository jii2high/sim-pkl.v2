---
version: alpha
name: SIM PKL SMKN 1 Kota Bekasi
description: Sistem visual dan panduan antarmuka untuk aplikasi manajemen PKL SMKN 1 Kota Bekasi. Mobile-first, bahasa Indonesia, tenang dan jelas, dengan warna turunan logo sekolah.
colors:
    primary: '#0B6BA6'
    on-primary: '#FFFFFF'
    primary-container: '#D6EEFA'
    on-primary-container: '#063A5B'
    brand-cyan: '#03A9E8'
    secondary: '#4A4F55'
    on-secondary: '#FFFFFF'
    tertiary: '#D81B4F'
    on-tertiary: '#FFFFFF'
    neutral: '#F6F8FA'
    success: '#1B7A3D'
    success-container: '#DCF5E3'
    on-success-container: '#14532D'
    warning: '#B45309'
    warning-container: '#FFF1CC'
    on-warning-container: '#7A4B00'
    error: '#B3261E'
    on-error: '#FFFFFF'
    error-container: '#FDE8E6'
    on-error-container: '#B3261E'
    neutral-container: '#E8EEF3'
    on-neutral-container: '#3A4651'
    print-ink: '#000000'
    print-paper: '#FFFFFF'
    light:
        surface: '#F6F8FA'
        surface-container-low: '#EEF2F6'
        surface-container: '#FFFFFF'
        on-surface: '#1B2229'
        on-surface-variant: '#4B5661'
        outline: '#D5DDE4'
        outline-strong: '#6B7885'
        inverse-surface: '#1B2229'
        on-inverse-surface: '#F6F8FA'
    dark:
        primary: '#6CC4F0'
        on-primary: '#00334D'
        surface: '#0F1720'
        surface-container-low: '#121B24'
        surface-container: '#17212B'
        on-surface: '#E6EBF0'
        on-surface-variant: '#A9B4BF'
        outline: '#2A3743'
        outline-strong: '#7F8D9A'
typography:
    headline-display:
        fontFamily: Inter
        fontSize: 28px
        fontWeight: 700
        lineHeight: 1.2
        letterSpacing: -0.01em
    headline-lg:
        fontFamily: Inter
        fontSize: 24px
        fontWeight: 700
        lineHeight: 1.25
    headline-md:
        fontFamily: Inter
        fontSize: 20px
        fontWeight: 600
        lineHeight: 1.3
    headline-sm:
        fontFamily: Inter
        fontSize: 18px
        fontWeight: 600
        lineHeight: 1.35
    body-lg:
        fontFamily: Inter
        fontSize: 18px
        fontWeight: 400
        lineHeight: 1.6
    body-md:
        fontFamily: Inter
        fontSize: 16px
        fontWeight: 400
        lineHeight: 1.6
    body-sm:
        fontFamily: Inter
        fontSize: 14px
        fontWeight: 400
        lineHeight: 1.5
    label-lg:
        fontFamily: Inter
        fontSize: 16px
        fontWeight: 600
        lineHeight: 1.25
    label-md:
        fontFamily: Inter
        fontSize: 14px
        fontWeight: 600
        lineHeight: 1.25
    label-sm:
        fontFamily: Inter
        fontSize: 12px
        fontWeight: 600
        lineHeight: 1.25
        letterSpacing: 0.02em
    data-tabular:
        fontFamily: Inter
        fontSize: 14px
        fontWeight: 500
        lineHeight: 1.4
        fontFeature: "'tnum' 1"
    # Print sizes keep their point equivalents in comments (96dpi: 1pt = 1.333px);
    # DESIGN.md only accepts px/rem/em, so the px form is authoritative here.
    print-title: # 14pt
        fontFamily: Times New Roman
        fontSize: 18.667px
        fontWeight: 700
        lineHeight: 1.3
    print-body: # 12pt
        fontFamily: Times New Roman
        fontSize: 16px
        fontWeight: 400
        lineHeight: 1.5
    print-small: # 10pt
        fontFamily: Times New Roman
        fontSize: 13.333px
        fontWeight: 400
        lineHeight: 1.4
rounded:
    sm: 4px
    md: 8px
    lg: 12px
    xl: 16px
    full: 9999px
spacing:
    xs: 4px
    sm: 8px
    md: 16px
    lg: 24px
    xl: 32px
    xxl: 48px
    gutter: 16px
    page-margin-mobile: 16px
    page-margin-desktop: 32px
    content-max-width: 1280px
    reading-max-width: 720px
    sidebar-width: 256px
    sidebar-width-collapsed: 56px
    topbar-height: 56px
    bottom-nav-height: 64px
    touch-target: 44px
motion:
    state-change:
        duration: 100ms
        delay: 0ms
        timingFunction: ease-out
    surface-enter:
        duration: 250ms
        delay: 0ms
        timingFunction: cubic-bezier(0.2, 0, 0, 1)
    surface-exit:
        duration: 150ms
        delay: 0ms
        timingFunction: cubic-bezier(0.3, 0, 1, 1)
    page-transition:
        duration: 300ms
        delay: 0ms
        timingFunction: cubic-bezier(0.2, 0, 0, 1)
    list-reveal:
        duration: 200ms
        delay: 30ms
        timingFunction: ease-out
    scroll-reveal:
        duration: 600ms
        delay: 0ms
        timingFunction: cubic-bezier(0.2, 0, 0, 1)
components:
    button-primary:
        backgroundColor: '{colors.primary}'
        textColor: '{colors.on-primary}'
        typography: '{typography.label-lg}'
        rounded: '{rounded.md}'
        height: '{spacing.touch-target}'
        padding: 16px
    button-primary-hover:
        backgroundColor: '#074A73'
    button-secondary:
        backgroundColor: '{colors.primary-container}'
        textColor: '{colors.on-primary-container}'
        typography: '{typography.label-lg}'
        rounded: '{rounded.md}'
        height: '{spacing.touch-target}'
        padding: 16px
    button-destructive:
        backgroundColor: '{colors.error}'
        textColor: '{colors.on-error}'
        typography: '{typography.label-lg}'
        rounded: '{rounded.md}'
        height: '{spacing.touch-target}'
        padding: 16px
    button-ghost:
        backgroundColor: 'transparent'
        textColor: '{colors.primary}'
        typography: '{typography.label-lg}'
        rounded: '{rounded.md}'
        height: '{spacing.touch-target}'
        padding: 12px
    input-default:
        backgroundColor: '{colors.light.surface-container}'
        textColor: '{colors.light.on-surface}'
        typography: '{typography.body-md}'
        rounded: '{rounded.md}'
        height: '{spacing.touch-target}'
        padding: 12px
    input-error:
        backgroundColor: '{colors.light.surface-container}'
        textColor: '{colors.error}'
        typography: '{typography.body-md}'
        rounded: '{rounded.md}'
        height: '{spacing.touch-target}'
        padding: 12px
    card:
        backgroundColor: '{colors.light.surface-container}'
        textColor: '{colors.light.on-surface}'
        rounded: '{rounded.lg}'
        padding: 16px
    card-hero:
        backgroundColor: '{colors.primary-container}'
        textColor: '{colors.on-primary-container}'
        typography: '{typography.headline-md}'
        rounded: '{rounded.xl}'
        padding: 24px
    badge-info:
        backgroundColor: '{colors.primary-container}'
        textColor: '{colors.on-primary-container}'
        typography: '{typography.label-sm}'
        rounded: '{rounded.full}'
        padding: 8px
    badge-success:
        backgroundColor: '{colors.success-container}'
        textColor: '{colors.on-success-container}'
        typography: '{typography.label-sm}'
        rounded: '{rounded.full}'
        padding: 8px
    badge-warning:
        backgroundColor: '{colors.warning-container}'
        textColor: '{colors.on-warning-container}'
        typography: '{typography.label-sm}'
        rounded: '{rounded.full}'
        padding: 8px
    badge-error:
        backgroundColor: '{colors.error-container}'
        textColor: '{colors.on-error-container}'
        typography: '{typography.label-sm}'
        rounded: '{rounded.full}'
        padding: 8px
    badge-neutral:
        backgroundColor: '{colors.neutral-container}'
        textColor: '{colors.on-neutral-container}'
        typography: '{typography.label-sm}'
        rounded: '{rounded.full}'
        padding: 8px
    banner-warning:
        backgroundColor: '{colors.warning-container}'
        textColor: '{colors.on-warning-container}'
        typography: '{typography.body-md}'
        rounded: '{rounded.md}'
        padding: 16px
    banner-error:
        backgroundColor: '{colors.error-container}'
        textColor: '{colors.on-error-container}'
        typography: '{typography.body-md}'
        rounded: '{rounded.md}'
        padding: 16px
    sidebar:
        backgroundColor: '{colors.light.surface-container}'
        textColor: '{colors.light.on-surface}'
        width: '{spacing.sidebar-width}'
    sidebar-item-active:
        backgroundColor: '{colors.primary-container}'
        textColor: '{colors.on-primary-container}'
        typography: '{typography.label-md}'
        rounded: '{rounded.md}'
        height: '{spacing.touch-target}'
    bottom-nav:
        backgroundColor: '{colors.light.surface-container}'
        textColor: '{colors.light.on-surface-variant}'
        typography: '{typography.label-sm}'
        height: '{spacing.bottom-nav-height}'
    tooltip:
        backgroundColor: '{colors.light.inverse-surface}'
        textColor: '{colors.light.on-inverse-surface}'
        typography: '{typography.body-sm}'
        rounded: '{rounded.sm}'
        padding: 8px
    stepper-step-done:
        backgroundColor: '{colors.success}'
        textColor: '{colors.on-primary}'
        size: 32px
        rounded: '{rounded.full}'
    stepper-step-current:
        backgroundColor: '{colors.primary}'
        textColor: '{colors.on-primary}'
        size: 32px
        rounded: '{rounded.full}'
    stepper-step-rejected:
        backgroundColor: '{colors.error}'
        textColor: '{colors.on-error}'
        size: 32px
        rounded: '{rounded.full}'
    stepper-step-pending:
        backgroundColor: '{colors.neutral-container}'
        textColor: '{colors.on-neutral-container}'
        size: 32px
        rounded: '{rounded.full}'
---

# DESIGN.md: SIM PKL SMKN 1 Kota Bekasi

Dokumen ini hanya memuat kebutuhan frontend: library, komponen UI, dan deskripsi tampilan tiap halaman. Perilaku dan aturan produk ada di `PRD.md`; arsitektur, keamanan, performa, dan operasional ada di `TRD.md`. Token di bagian atas bersifat normatif, prosa menjelaskan cara memakainya.

## Overview

Aplikasi ini dipakai oleh ±1.752 siswa SMK, guru, kepala program, hubungan industri, kepala sekolah, serta pihak industri yang sama sekali tidak terbiasa dengan sistem sekolah. Sebagian besar membukanya dari ponsel Android di jaringan 4G yang tidak selalu stabil.

**Karakter**: tenang, jelas, tepercaya. Terasa seperti instansi pendidikan yang rapi, bukan seperti aplikasi hiburan. Hangat bagi siswa, ringkas bagi staf, dan sangat sederhana bagi tamu eksternal.

**Prinsip**

1. **Mobile-first di 360px.** Desain dimulai dari layar kecil lalu diperluas ke desktop. Tabel menjadi daftar kartu, aksi utama berada di area jempol.
2. **Satu layar, satu aksi utama.** Setiap halaman punya satu tombol primer yang jelas.
3. **Kotak masuk per peran.** Dashboard tiap peran berisi tugas yang menunggu, dengan angka badge dan tautan langsung ke tempat mengerjakannya.
4. **Halaman bersyarat tidak pernah kosong.** Kalau terkunci, tampilkan alasan, apa yang kurang, dan langkah berikutnya (lihat Pola Layar, Terkunci).
5. **Aksi tidak bisa dibatalkan selalu dikonfirmasi** dengan ringkasan dan, untuk tanda tangan digital, konfirmasi password (PRD BR-72).
6. **Status tidak hanya lewat warna.** Selalu ada ikon dan teks.
7. **Bahasa sederhana.** Siswa membaca "Langkah kamu sekarang", bukan istilah sistem.

**Identitas dan aset rujukan.** Warna diturunkan dari logo sekolah. Aplikasi belum punya logo sendiri, jadi untuk sementara header memakai logo sekolah bersama nama aplikasi berupa teks (wordmark). Nama sementara aplikasi: "SIM PKL". Logo aplikasi dapat ditambahkan nanti tanpa mengubah token.

- Logo sekolah: `@docs/school-assets/images/logo-smkn1-kota-bekasi.png`
- Contoh surat pengantar: `@docs/school-assets/documents/contoh-surat-pengantar-pkl.pdf`
- Contoh surat tugas visitasi: `@docs/school-assets/documents/contoh-surat-tugas-visitasi.pdf`
- Contoh formulir penilaian RPL: `@docs/school-assets/documents/contoh-formulir-penilaian-rpl.pdf`
- Contoh formulir penilaian DKV: `@docs/school-assets/documents/contoh-formulir-penilaian-dkv.pdf`

Penamaan berkas aset memakai huruf kecil, kebab-case, tanpa spasi atau tanda baca, berpola `{jenis}-{nama}.{ekstensi}`: `logo-` untuk logo, `contoh-` untuk contoh dokumen. Ekstensi `.pdf` adalah asumsi dan mengikuti berkas asli saat diganti nama.

## Library Frontend

Pilihan di bawah mengikuti starter kit Laravel React. Versi dan cara pemasangan ditetapkan di `TRD.md`.

| Library                                   | Dipakai untuk                                         | Catatan                                                                                                                                                                                                                                                                            |
| ----------------------------------------- | ----------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| React + TypeScript                        | Seluruh antarmuka                                     |                                                                                                                                                                                                                                                                                    |
| Inertia                                   | Halaman dan form (`useForm`)                          | Tanpa SSR                                                                                                                                                                                                                                                                          |
| Tailwind CSS 4                            | Styling; token dokumen ini menjadi CSS variables tema | Tidak ada warna heksa di komponen                                                                                                                                                                                                                                                  |
| shadcn/ui                                 | Komponen dasar (daftar di bagian Components)          | Dipasang lewat CLI                                                                                                                                                                                                                                                                 |
| lucide-react                              | Ikon, satu keluarga dengan tebal garis seragam        | Bawaan shadcn                                                                                                                                                                                                                                                                      |
| Sonner                                    | Toast                                                 | Bila itu yang diarahkan registri shadcn saat dipasang                                                                                                                                                                                                                              |
| react-day-picker + date-fns (locale `id`) | Date Picker dan kalender pemilih tanggal              | Ikut komponen `calendar` shadcn                                                                                                                                                                                                                                                    |
| Penampil PDF bawaan peramban              | Pratinjau PDF                                         | Tanpa library tambahan. Ditanam lewat `<iframe>` bila `navigator.pdfViewerEnabled` bernilai true; bila tidak, tombol "Buka PDF" membuka penampil bawaan di tab baru (Chrome Android sejak versi 135 membuka PDF langsung di penampil bawaannya; mode Incognito menawarkan unduhan) |
| motion                                    | Gerak komponen di seluruh aplikasi                    | Fitur ringan (`LazyMotion`)                                                                                                                                                                                                                                                        |
| GSAP + ScrollTrigger                      | Animasi scroll halaman publik                         | Dimuat malas, hanya landing                                                                                                                                                                                                                                                        |
| Lenis                                     | Gulir halus halaman publik                            | Hanya landing dan FAQ                                                                                                                                                                                                                                                              |
| @fontsource-variable/inter                | Font Inter, di-host sendiri                           | Subset Latin                                                                                                                                                                                                                                                                       |

**Sengaja tidak dipakai**: pustaka PDF (react-pdf/pdf.js), pustaka kanban, kalender penuh, drag-and-drop, tabel berat (mis. TanStack Table), dan state manager global. Fiturnya sudah dikeluarkan dari produk atau cukup dengan komponen di atas.

## Colors

Palet berakar pada tiga warna logo: biru langit roda gigi, merah muda tua pada petir, dan abu-abu gelap pada bingkai. Warna biru logo terlalu terang untuk teks atau tombol berlabel putih, jadi biru aksi memakai varian yang lebih gelap.

- **Primary (#0B6BA6):** biru aksi. Tombol utama, tautan, tab aktif, fokus. Kontras dengan putih 5,7:1.
- **Primary container (#D6EEFA):** latar lembut biru untuk kartu "Langkah kamu sekarang", item sidebar aktif, badge informasi. Teks di atasnya memakai **on-primary-container (#063A5B)**, kontras 9,9:1.
- **Brand cyan (#03A9E8):** biru asli logo. Hanya untuk dekorasi dan ilustrasi (garis, ikon besar, latar landing). Jangan dipakai sebagai warna teks atau tombol.
- **Secondary (#4A4F55):** abu-abu gelap dari bingkai logo. Teks sekunder, ikon, dan elemen utilitas.
- **Tertiary (#D81B4F):** merah muda tua dari petir logo. Sorotan merek saja (angka penting di landing, ilustrasi). **Tidak dipakai untuk status galat**, supaya tidak tertukar dengan kesalahan.
- **Neutral (#F6F8FA):** latar halaman yang sejuk dan tidak menyilaukan.
- **Status**: success (hijau), warning (kuning tua), error (merah standar), info (memakai primary container), neutral (abu-abu muda). Tiap status punya warna kontainer dan warna teks khusus agar lolos kontras.

**Mode.** Token mode-dependen berada di grup `light` dan `dark`. Mode terang adalah dasar; mode gelap mengikuti pengaturan perangkat dan hanya mendefinisikan permukaan, teks, dan primary. Token gelap lain diturunkan saat implementasi dan divalidasi dengan linter kontras.

**Status dan nada badge**

| Status                                         | Label di antarmuka                                       | Nada    |
| ---------------------------------------------- | -------------------------------------------------------- | ------- |
| `draft`                                        | Draf                                                     | Neutral |
| `menunggu_verifikasi_kaprog`                   | Menunggu verifikasi Kaprog                               | Info    |
| `menunggu_ttd_walas`                           | Menunggu tanda tangan wali kelas                         | Info    |
| `menunggu_surat_pengantar`                     | Menunggu surat pengantar                                 | Info    |
| `surat_pengantar_terbit`                       | Surat pengantar terbit                                   | Info    |
| `menunggu_balasan_perusahaan`                  | Menunggu balasan perusahaan                              | Warning |
| `sedang_pkl`                                   | Sedang PKL                                               | Success |
| `ditolak_kaprog`, `ditolak_walas`, `rejected`  | Ditolak Kaprog / Ditolak wali kelas / Ditolak perusahaan | Error   |
| `tidak_ada_balasan`, `dibatalkan`, `withdrawn` | Tidak ada balasan / Dibatalkan / Mengundurkan diri       | Neutral |
| Laporan `menunggu_bagian_akhir`                | Belum Bagian Akhir                                       | Neutral |
| Laporan `menunggu_unggah`                      | Menunggu laporan final                                   | Warning |
| Laporan `dalam_pengesahan`                     | Dalam pengesahan                                         | Info    |
| Laporan `menunggu_revisi`                      | Menunggu revisi                                          | Warning |
| Laporan `legit`                                | Laporan sah                                              | Success |
| Surat berlaku                                  | Berlaku                                                  | Success |
| Surat digantikan                               | Digantikan                                               | Neutral |
| Surat dicabut                                  | Dicabut                                                  | Error   |
| Kuota perusahaan melewati batas                | Melebihi kuota                                           | Warning |

Setiap badge selalu berisi ikon kecil dan teks, tidak pernah warna saja.

## Typography

Font utama **Inter**, dipakai dalam satu keluarga untuk seluruh aplikasi, dengan tumpukan cadangan sistem (`system-ui`, `Segoe UI`, `Roboto`) agar teks tetap tampil saat font belum termuat.

- **Headline:** Inter Bold/Semi-Bold. Judul halaman memakai `headline-lg` (24px) di ponsel dan boleh naik di desktop; `headline-display` hanya untuk landing.
- **Body:** Inter Regular 16px untuk teks isi dan isian form. Tidak ada teks isi di bawah 14px.
- **Label:** Inter Semi-Bold untuk tombol, tab, dan nama kolom. `label-sm` (12px) hanya untuk badge dan keterangan singkat.
- **Data:** `data-tabular` memakai angka tabular agar kolom nomor surat, nilai, dan hitungan sejajar.
- **Cetak:** dokumen cetak memakai `print-*` dengan font serif Times New Roman 12pt sebagai asumsi awal, lalu disesuaikan dengan contoh dokumen sekolah.

Teks panjang dibatasi lebar baca maksimal `reading-max-width` (720px).

## Layout

Pendekatan: **fluid satu kolom di ponsel**, **grid terpusat dengan lebar maksimal 1280px di desktop**. Skala spasi berbasis 4px (`xs` 4, `sm` 8, `md` 16, `lg` 24, `xl` 32, `xxl` 48).

- **Ponsel (<640px):** satu kolom, margin halaman 16px, jarak antar elemen 16px. Aksi utama di bagian bawah atau tepat di bawah konten terkait.
- **Tablet (≥768px):** dua kolom untuk detail dan panel samping; navigasi tetap lewat burger menu.
- **Desktop (≥1024px):** sidebar tetap 256px (dapat diciutkan ke 56px), konten terpusat, margin 32px.
- **Area sentuh minimal 44px** (`touch-target`) pada tombol, baris daftar, tab, dan kontrol form. Jarak antar target sentuh minimal 8px.
- **Navigasi responsif:** `sidebar-01` tampil tetap di layar ≥1024px. Di bawah itu (tablet dan ponsel) ia berubah menjadi burger menu yang membuka sidebar sebagai sheet. Titik pindah memakai 1024px, bukan 768px bawaan shadcn.
- **Bar atas** setinggi 56px: tombol burger (di bawah 1024px), breadcrumb, lonceng notifikasi, dan avatar profil di ujung kanan.
- **Bar navigasi bawah** 64px hanya untuk Siswa di ponsel (lihat Navigasi).
- **Tabel ke kartu:** tabel di bawah 768px berubah menjadi daftar kartu (komponen Item), kolom paling penting di baris atas, aksi di kanan atau di bawah.
- **Area aman:** konten tidak boleh tertutup bar bawah atau tepi layar berlekuk.

## Elevation & Depth

Hierarki dibentuk lewat **lapisan warna dan garis tipis**, bukan bayangan tebal. Latar halaman memakai `surface` (abu-abu sejuk), kartu memakai `surface-container` (putih) dengan garis `outline`.

- Bayangan hanya untuk elemen melayang: menu, popover, dialog, toast. Cukup satu tingkat bayangan lembut.
- Garis input memakai `outline-strong` (kontras 4,5:1) supaya batas kolom terlihat jelas; pemisah dekoratif memakai `outline`.
- Dialog menggelapkan latar secukupnya dan mengunci fokus di dalamnya.

## Shapes

Bahasa bentuk: **membulat ramah namun tegas**. Tombol dan input memakai radius 8px, kartu 12px, kartu hero 16px, badge dan penanda stepper berbentuk bulat penuh. Jangan mencampur sudut tajam dan membulat dalam satu layar. Ikon memakai garis seragam (satu keluarga ikon, tebal garis konsisten).

## Motion & Micro-interaction

Gerak dibuat supaya aplikasi terasa **hidup dan responsif, bukan kaku**, tetapi tetap ringan di Android kelas menengah. Gerak tidak pernah menjadi satu-satunya penanda perubahan.

**Pembagian peran pustaka**

| Pustaka                  | Dipakai untuk                                                                                                                                            | Tidak dipakai untuk                                                                                                                    |
| ------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------- |
| **motion**               | Gerak komponen di seluruh aplikasi: masuk/keluar dialog, sheet, toast, popover; indikator tab; perubahan stepper; urutan muncul daftar; transisi halaman | Animasi scroll panjang                                                                                                                 |
| **GSAP + ScrollTrigger** | Halaman publik: animasi scroll di landing (peta alur, penjelasan langkah)                                                                                | Area kerja internal, form, tabel                                                                                                       |
| **Lenis** (gulir halus)  | Halaman publik (landing, FAQ)                                                                                                                            | Area internal, dan elemen yang punya scroll sendiri: tabel lebar, matriks penilaian, dialog, sheet, daftar panjang di portal eksternal |

Alasannya: pada area kerja, gulir halus buatan dan animasi berbasis scroll mengganggu tabel dan form, serta berat bagi perangkat sederhana.

**Aturan gerak**

- **Yang bergerak:** perubahan keadaan tombol dan tab, kemunculan permukaan (dialog, sheet, toast, popover), kemunculan daftar, kemajuan stepper, dan transisi antar halaman. **Yang sengaja tidak bergerak:** angka nilai, status TTD, dan isi tabel data setelah dimuat.
- **Ritme:** perubahan kecil cepat (100ms), permukaan masuk lebih lama dan melambat (250ms), keluar lebih singkat dan mempercepat (150ms), transisi halaman 300ms, kemunculan daftar bertahap 30ms per item (maksimal 8 item pertama), efek scroll publik 600ms.
- **Hanya animasikan `transform` dan `opacity`.** Jangan menganimasikan lebar, tinggi, atau posisi yang memaksa tata letak dihitung ulang.
- **Hormati `prefers-reduced-motion`:** gulir halus Lenis dan seluruh animasi GSAP dimatikan, animasi motion menyusut menjadi pudar sederhana. Preferensi ini dapat ditimpa di **Profil → Tampilan**: "Ikut perangkat" (default), "Aktif" (selalu beranimasi), atau "Nonaktif" (pudar saja).
- **Tidak ada animasi berulang dan tidak ada gerak dekoratif murni.** Indikator memuat boleh berputar.
- **Muat lambat:** pustaka animasi tidak boleh menghambat tampilnya konten. Konten selalu terbaca meskipun skrip animasi belum aktif.

## Voice & Content Strategy

- **Nada suara:** hangat, jelas, sopan. Kalimat pendek, langsung ke inti, tanpa seruan berlebihan atau basa-basi. Tidak menggurui dan tidak menyalahkan pengguna.
- **Sapaan:** siswa disapa **"kamu"**. Guru, wali kelas, Kaprog, Hubin, Kepsek, dan pihak eksternal disapa **"Anda"**.
- **Kapitalisasi:** huruf kapital hanya di awal kalimat dan nama diri (sentence case), konsisten pada judul, tombol, label form, dan menu.
- **Terminologi baku** (satu istilah untuk satu konsep):

| Pakai                                                                      | Hindari                                      |
| -------------------------------------------------------------------------- | -------------------------------------------- |
| Pengajuan                                                                  | Permohonan, request                          |
| Surat pengantar                                                            | Surat PKL, surat izin                        |
| Surat balasan                                                              | Surat jawaban                                |
| Pembimbing industri, Kepala industri                                       | Mentor, supervisor                           |
| Penanda tangan                                                             | Signer                                       |
| Setujui / Tolak                                                            | Approve / Reject                             |
| Kirim, Unggah                                                              | Submit, upload                               |
| Pengesahan laporan; tanda tangan (di halaman siswa), TTD (di halaman staf) | Sign-off                                     |
| Formulir penilaian, Alokasi Waktu                                          | Form builder (di antarmuka), time allocation |
| Mengundurkan diri (ke siswa), Tandai mundur (ke Kaprog)                    | Withdraw, drop                               |
| Digantikan (surat yang diterbitkan ulang)                                  | Void, expired                                |

Singkatan **Kaprog** dan **Hubin** dijelaskan sekali pada kemunculan pertama di tiap peran ("Kaprog (Kepala Program)").

- **Label tombol:** frasa kerja yang menyebut hasilnya: "Ajukan PKL", "Unggah surat balasan", "Setujui pengajuan", "Tolak dan beri catatan", "Tanda tangani 12 laporan". Tidak memakai "OK", "Submit", atau "Ya".
- **Keadaan kosong:** menjelaskan apa yang biasanya ada di sini, mengapa kosong, dan satu langkah berikutnya. Contoh: "Belum ada pengajuan. Mulai dengan memilih perusahaan tujuan PKL-mu."
- **Keadaan terkunci:** kalimat pertama menyebut alasan, kalimat kedua apa yang perlu dipenuhi, lalu tombol menuju tempatnya. Contoh: "Bimbingan belum dibuka. Bimbingan tersedia setelah perusahaan menerimamu."
- **Hasil pencarian kosong:** "Tidak ada hasil untuk '[kata]'. Coba kata lain atau hapus filter."
- **Keadaan galat:** menyebut apa yang gagal dan langkah selanjutnya, tanpa kode teknis. Galat login dan tautan tidak valid memakai pesan netral yang tidak mengungkap apakah akun atau data ada.
- **Keadaan memuat:** kerangka abu-abu untuk halaman, spinner kecil untuk aksi; tidak memakai tulisan "Loading".
- **Angka, tanggal, satuan:** tanggal "25 Nov 2026" (tabel dan detail) atau "25 November 2026" (dokumen), jam 24 jam "13.30 WIB", durasi "3 hari kerja", nilai memakai koma desimal "85,00", ukuran berkas "2,4 MB", satuan dipisah spasi.
- **Konfirmasi aksi tidak bisa dibatalkan:** judul menyebut aksinya, isi menyebut jumlah dan akibatnya, tombol menyebut aksinya. Contoh: "Anda akan menandatangani 12 laporan. Tanda tangan tidak dapat dibatalkan."
- **Peringatan kuota (Kaprog):** "Perusahaan ini sudah terisi 6 dari 6 siswa. Penerimaan tetap bisa dilanjutkan dengan alasan yang akan dicatat."
- **Sesi habis:** "Sesi Anda akan berakhir dalam 60 detik. Tetap masuk?" dan setelah berakhir "Sesi berakhir karena tidak ada aktivitas. Masuk lagi untuk melanjutkan."

## Components

Aturan umum: ambil dari shadcn/ui bila tersedia, buat custom hanya bila tidak ada padanannya. Semua komponen mematuhi token di atas, area sentuh 44px, dan fokus terlihat jelas (cincin 2px `primary` dengan offset 2px).

### Dari shadcn/ui (daftar yang disetujui)

| Komponen     | Dipakai untuk                                                                                                                                                                                 |
| ------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `sidebar-01` | Navigasi utama per peran. Tetap di desktop (dapat diciutkan), berubah menjadi burger menu di tablet dan ponsel                                                                                |
| `accordion`  | FAQ publik                                                                                                                                                                                    |
| `attachment` | Unggah dan tampilan berkas: surat balasan, bimbingan, laporan final, bukti TTD basah, dokumentasi visitasi, scan TTD Kepsek. Menampilkan nama, ukuran, jenis, kemajuan, galat, dan aksi hapus |
| `breadcrumb` | Menunjukkan posisi dalam halaman bertab dan detail (mis. Persuratan / Surat pengantar). Di ponsel dipersingkat menjadi dua tingkat terakhir                                                   |
| `checkbox`   | Isian form dan pemilihan baris (varian tabel) untuk aksi massal                                                                                                                               |
| Date Picker  | Tanggal periode, tanggal PKL, tanggal sidang, masa berlaku. Format tampilan "25 Nov 2026", zona WIB                                                                                           |
| `empty`      | Keadaan kosong dan keadaan terkunci                                                                                                                                                           |
| `input-otp`  | Kode OTP email di portal eksternal; hitung mundur ditampilkan di bawahnya                                                                                                                     |
| `item`       | Baris daftar, kartu hasil perubahan tabel di ponsel, daftar notifikasi, dokumen                                                                                                               |
| `skeleton`   | Indikator memuat halaman dan daftar                                                                                                                                                           |
| `spinner`    | Indikator memuat kecil di dalam komponen, mis. tombol setelah diklik                                                                                                                          |
| `tabs`       | Perpindahan bagian dalam satu halaman                                                                                                                                                         |
| `toast`      | Umpan balik singkat setelah aksi                                                                                                                                                              |
| `tooltip`    | Penjelasan tambahan di desktop                                                                                                                                                                |

**Catatan penggunaan**

- **Tooltip tidak muncul di layar sentuh.** Alasan tombol nonaktif harus selalu tampil sebagai teks di sebelah tombol; tooltip hanya pelengkap di desktop.
- **Toast:** berhasil singkat (4 detik, hilang sendiri), galat bertahan sampai ditutup dan memberi langkah berikutnya, dibacakan lewat wilayah `aria-live`. Registri shadcn versi terbaru dapat mengarahkan toast ke Sonner; ikuti arahan versi yang terpasang.
- **Tab dan breadcrumb:** tab dapat digulir mendatar di ponsel dengan penanda tepi, jumlah tugas ditampilkan sebagai angka di tab. Breadcrumb tidak menggantikan tab, hanya menunjukkan posisi.
- **Checkbox tabel:** pilih semua di halaman, hitungan terpilih ("3 dipilih"), baris yang tidak memenuhi syarat dinonaktifkan dengan alasan tertulis di baris.
- **Date Picker:** tanggal sidang dipasangkan dengan pemilih slot waktu.
- **Input OTP:** panjang kode mengikuti `TRD.md` (usulan 6 digit), pesan galat seragam, tombol "Kirim ulang" aktif setelah hitung mundur selesai.

### Tambahan shadcn/ui yang dibutuhkan (disetujui)

Layar di PRD tidak dapat dibangun tanpa ini, atau sebagian sudah otomatis ikut terpasang bersama komponen di atas:

`button`, `input`, `label`, `textarea`, `select`, `radio-group`, `form`, `card`, `badge`, `table`, `pagination`, `dialog`, `alert-dialog` (konfirmasi aksi tidak bisa dibatalkan), `sheet`, `dropdown-menu`, `popover` dan `command` (pencarian perusahaan di form pengajuan), `calendar`, `separator`, `avatar`, `progress`, `alert`, `scroll-area`, `switch` (opsi formulir penilaian), `collapsible`.

### Komponen custom (tidak ada di shadcn/ui)

| Komponen                          | Fungsi dan perilaku                                                                                                                                                                                                                                                                                                                                                                                                    |
| --------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Kartu "Langkah kamu sekarang"** | Kartu hero di Beranda siswa: status dalam bahasa sederhana, apa yang harus dilakukan, satu tombol aksi. Memakai `card-hero`                                                                                                                                                                                                                                                                                            |
| **Peta alur**                     | Tahapan Pengajuan → Surat pengantar → Penerimaan → Bimbingan → Pengesahan laporan → Sidang → Nilai dengan posisi siswa ditandai. Mendatar dengan scroll-snap di ponsel, tegak di layar lebar                                                                                                                                                                                                                           |
| **Linimasa status**               | Daftar vertikal peristiwa (siapa, kapan, keputusan, catatan), termasuk catatan penolakan                                                                                                                                                                                                                                                                                                                               |
| **Badge status**                  | Ikon + teks sesuai tabel status                                                                                                                                                                                                                                                                                                                                                                                        |
| **Indikator kuota**               | Teks "Terisi 4 dari 6" dengan batang bersegmen; bila penuh atau melebihi tampil badge "Melebihi kuota" dan peringatan; tampil di Verifikasi dan Penerimaan                                                                                                                                                                                                                                                             |
| **Stepper 5-TTD**                 | Lima langkah: Guru, Kaprog, Pembimbing industri, Kepala industri, Kepsek. Tiap langkah menampilkan nama dan peran penanda tangan, status (selesai, sekarang, ditolak, menunggu), waktu, versi berkas (v1, v2), catatan penolakan, dan penanda "TTD basah oleh Hubin" untuk fallback. Mendatar di desktop, tegak di ponsel                                                                                              |
| **Panel ringkasan konfirmasi**    | Layar atau dialog sebelum TTD massal, rilis nilai, dan aksi tak bisa dibatalkan: jumlah, daftar, akibat, dan kolom konfirmasi password                                                                                                                                                                                                                                                                                 |
| **Hasil aksi massal**             | Daftar per laporan setelah aksi massal: berhasil dan gagal beserta alasannya                                                                                                                                                                                                                                                                                                                                           |
| **Bar aksi massal**               | Bar melayang saat baris dipilih; di ponsel berada tepat di atas bar navigasi bawah                                                                                                                                                                                                                                                                                                                                     |
| **Pratinjau PDF**                 | Memakai penampil PDF bawaan peramban, dengan pemilih versi (v1, v2) dan tombol unduh. Bila peramban dapat menanam PDF, pratinjau tampil di halaman; bila tidak, tampil kartu berkas dengan tombol "Buka PDF" (tab baru) dan "Unduh". Keadaan: memuat (kerangka), siap, dan "Pratinjau belum tersedia" dengan tombol unduh. Berkas Word tidak dipratinjau: tampil kartu berkas dengan tombol "Unduh berkas asli (Word)" |
| **Kotak cari daftar**             | Kolom cari di bagian atas tiap daftar (siswa, perusahaan, nomor surat, sesuai isi daftar), memfilter setelah jeda ketik singkat. Hasil hanya data dalam cakupan peran pencari; kosong memakai pesan hasil kosong                                                                                                                                                                                                       |
| **Pencarian perusahaan**          | `popover` + `command` di form pengajuan: hasil muncul saat mengetik, memilih mengisi data otomatis; modal peringatan bila nama mirip perusahaan yang sudah ada                                                                                                                                                                                                                                                         |
| **Daftar jadwal sidang**          | Daftar dikelompokkan per tanggal (judul tanggal lengket), tiap baris memuat jam, siswa, penguji, ruang; aksi geser per jadwal; penanda "Bentrok" pada baris dengan penguji atau ruang yang sama pada waktu yang sama                                                                                                                                                                                                   |
| **Pemilih slot waktu**            | Pilihan waktu sidang sesuai durasi slot di Pengaturan                                                                                                                                                                                                                                                                                                                                                                  |
| **Matriks penilaian**             | Tabel siswa × butir dengan kolom siswa menempel di desktop; di ponsel satu kartu per siswa dengan butir bertumpuk dan progres "terisi 3/6 siswa" menempel di atas. Tiap butir punya isian Nilai dan, bila opsi aktif, isian Alokasi Waktu. Bagian teks penjelas tampil sebagai baris keterangan tanpa isian. Kehadiran (sakit, izin, tanpa keterangan) dan catatan per siswa tampil hanya bila opsi formulir aktif     |
| **Editor formulir penilaian**     | Editor Bagian → Butir dengan tombol naik/turun untuk urutan, bagian boleh berupa teks penjelas saja, butir bisa berdeskripsi panjang, tiga `switch` opsi (Alokasi Waktu, Kehadiran, Catatan), tombol "Duplikat formulir", pratinjau cetak di desktop, dan banner terkunci bila sudah ada penilaian terisi                                                                                                              |
| **Editor Skema**                  | Daftar komponen (formulir sumber), isian bobot dengan penghitung total yang berubah warna bila tidak 100%, ambang opsional, tombol publish; terkunci dengan banner setelah ada nilai akhir difinalkan                                                                                                                                                                                                                  |
| **Ceklis kesiapan**               | Daftar syarat (laporan legit, Skema terpublikasi, penguji ditetapkan, penilaian industri masuk) dengan ikon terpenuhi/belum; syarat yang menghalangi dibedakan dari penanda                                                                                                                                                                                                                                            |
| **Banner status**                 | Peringatan atau galat tingkat halaman (scan TTD Kepsek belum ada, Skema belum dipublikasikan) dengan tombol menuju perbaikan                                                                                                                                                                                                                                                                                           |
| **Kartu tugas dashboard**         | Angka badge + judul tugas + tautan langsung                                                                                                                                                                                                                                                                                                                                                                            |
| **Kartu metrik**                  | Angka besar dengan label (M3 pengajuan/laporan macet, M6 jumlah per status) dan tautan ke daftar terkait                                                                                                                                                                                                                                                                                                               |
| **Panel notifikasi**              | Lonceng di bar atas dengan angka belum dibaca; membuka daftar `item` (titik belum dibaca, waktu relatif, tautan ke objek) dan tombol "Tandai semua dibaca". Angka diperbarui saat halaman dimuat ulang atau berpindah, tanpa pembaruan waktu nyata                                                                                                                                                                     |
| **Navigasi bawah**                | Bar bawah ikon+label untuk Siswa di ponsel, berisi empat item utama; menu lengkap lewat burger menu                                                                                                                                                                                                                                                                                                                    |
| **Pengalih peran**                | Pemilih peran aktif di kepala sidebar untuk pengguna multi-peran                                                                                                                                                                                                                                                                                                                                                       |
| **Menu avatar**                   | Avatar di bar atas membuka `dropdown-menu`: nama dan peran aktif, Profil, dan Keluar                                                                                                                                                                                                                                                                                                                                   |
| **Tampilan verifikasi**           | Hasil pemindaian QR: nomor, status (berlaku, digantikan, dicabut), tanggal; tampilan versi per penanda tangan                                                                                                                                                                                                                                                                                                          |

## Pola Layar

**Memuat.** Halaman memakai `skeleton` berbentuk tata letak sebenarnya; aksi kecil memakai `spinner` di dalam tombol dan tombol dinonaktifkan sampai selesai. Kerangka tidak ditampilkan terlalu singkat sehingga berkedip.

**Kosong.** Memakai `empty`: ikon sederhana, satu kalimat penjelasan, satu tombol aksi.

**Terkunci.** Variasi `empty` dengan tiga bagian: alasan terkunci, apa yang kurang, tombol menuju tempat memperbaikinya. Tombol aksi yang nonaktif selalu disertai alasan sebagai teks. Daftar halaman bersyarat:

| Halaman                     | Syarat                          | Yang ditampilkan sebelum syarat terpenuhi                                                                |
| --------------------------- | ------------------------------- | -------------------------------------------------------------------------------------------------------- |
| Siswa: Unggah surat balasan | Surat sudah ditandai diserahkan | Ajakan dengan tombol "Saya sudah menyerahkan surat ke perusahaan"                                        |
| Siswa: Bimbingan            | `sedang_pkl`                    | Pesan bahwa bimbingan tersedia setelah perusahaan menerima                                               |
| Siswa: Laporan              | Bagian Akhir ditandai           | Kartu progres "Bimbingan 2 dari 4 interaksi"                                                             |
| Siswa: Sidang               | Laporan legit                   | Ceklis syarat yang belum terpenuhi                                                                       |
| Siswa: Nilai                | Nilai dirilis                   | "Belum dirilis" + posisi sidang                                                                          |
| Guru: ACC final             | Bagian Akhir ditandai           | Tombol nonaktif dengan alasan                                                                            |
| Guru: Penilaian Industri    | Jendela H-1 bulan               | Tombol nonaktif + "tersedia mulai [tanggal]"                                                             |
| Kaprog: Terima pengajuan    | Surat balasan sudah diunggah    | Tombol "Terima" nonaktif dengan alasan; aksi lain (tidak ada balasan, ditolak perusahaan) tetap tersedia |
| Kaprog: Jadwal sidang       | Skema dipublikasikan            | Banner + tombol ke tab Skema                                                                             |
| Kaprog: Finalisasi nilai    | Semua komponen tersedia         | Daftar siswa dengan ceklis komponen yang kurang                                                          |
| Hubin: Persuratan           | Scan TTD Kepsek ada             | Banner + tombol ke Pengaturan; tombol terbitkan nonaktif dengan alasan                                   |
| Kepsek: TTD                 | Ada laporan di langkah 5        | "Tidak ada yang menunggu" + tautan riwayat                                                               |

**Daftar.** Setiap daftar memiliki kotak cari di atas, paginasi di bawah (jumlah baris per halaman ditetapkan di `TRD.md`; FAQ publik 7-10 item per halaman), dan pesan hasil kosong yang menyebut kata cari. Filter yang aktif terlihat sebagai chip yang dapat dilepas.

**Galat.** Halaman penuh untuk akses ditolak, tidak ditemukan, konflik, sesi habis, terlalu banyak percobaan (dengan waktu tunggu), pemeliharaan, dan kegagalan server, masing-masing dengan pesan bahasa Indonesia dan tombol kembali. Galat form tampil di bawah kolom, dikaitkan ke kolomnya, dan fokus pindah ke galat pertama.

**Form.** Label selalu terlihat (bukan hanya placeholder), kolom wajib ditandai, bantuan di bawah kolom, validasi saat selesai mengisi. Tombol kirim satu per layar. Isian panjang disimpan sebagai draf bila ada.

**Aksi massal.** Pilih baris dengan checkbox, bar aksi muncul, tekan aksi membuka panel ringkasan konfirmasi, hasil per laporan ditampilkan sesudahnya.

**Konfirmasi aksi tidak bisa dibatalkan.** Dialog dengan judul aksi, ringkasan jumlah dan akibat, tombol batal di kiri dan tombol aksi di kanan. Untuk tanda tangan digital ditambah kolom konfirmasi password.

**Unggah berkas.** Komponen `attachment` dengan batas jenis dan ukuran ditampilkan sebelum memilih berkas (bimbingan pdf/doc/docx maks. 10 MB, laporan final hanya pdf maks. 20 MB dengan petunjuk "Simpan atau ekspor dari Word sebagai PDF", gambar visitasi maks. 5 MB), kemajuan unggah, dan galat yang menjelaskan masalahnya.

**Pratinjau dan unduhan.** Berkas PDF tampil lewat Pratinjau PDF (penampil bawaan peramban) dengan tombol unduh. Berkas Word hanya menampilkan kartu berkas dengan tombol unduh berkas asli. Dokumen surat yang sudah terbit langsung dapat diunduh.

**Sesi.** Modal peringatan sebelum sesi habis dengan tombol "Tetap masuk"; setelah habis pengguna kembali ke login dengan tautan ke halaman yang tadi dibuka dan tanpa data tertinggal di layar. Isian yang belum disimpan tidak hilang tanpa peringatan.

## Navigasi

**Kerangka internal.** Desktop (≥1024px): sidebar kiri (`sidebar-01`) dengan menu berkelompok, bar atas berisi breadcrumb, lonceng notifikasi, dan avatar profil. Tablet dan ponsel: sidebar menjadi burger menu di bar atas; bar atas menampilkan judul halaman, lonceng, dan avatar. Kerangka yang sama dipakai di ponsel dan laptop, tanpa menu "Lainnya".

**Kepala sidebar:** nama aplikasi dengan logo sekolah dan pengalih peran (hanya untuk pengguna multi-peran). **Avatar di bar atas** membuka Menu avatar (Profil dan **Keluar**), tersedia di setiap halaman internal dan di semua ukuran layar.

**Menu per peran**

| Peran           | Menu                                                                                            |
| --------------- | ----------------------------------------------------------------------------------------------- |
| Siswa           | Beranda, Pengajuan, Dokumen Saya, Bimbingan, Laporan, Sidang, Nilai                             |
| Wali Kelas      | Dashboard, Gate TTD, Monitoring                                                                 |
| Guru Pembimbing | Dashboard, Bimbingan, Surat Tugas, Penilaian                                                    |
| Kaprog          | Dashboard, Pengajuan, Plotting, Surat Tugas, Laporan, Sidang, Penilaian                         |
| Hubin           | Dashboard, Master Data, Akun, Tahun Ajaran, Persuratan, Tindak Lanjut, FAQ, Laporan, Pengaturan |
| Kepsek          | Dashboard, TTD, Riwayat                                                                         |

Menu bersama di semua peran internal: lonceng notifikasi dan avatar (Profil, Keluar) di bar atas. Pencarian tersedia di dalam tiap daftar, bukan sebagai pencarian global.

**Navigasi bawah di ponsel.**

- Siswa: Beranda, Pengajuan, Bimbingan, Laporan. Dokumen Saya, Sidang, dan Nilai dibuka lewat burger menu.
- Peran lain tidak memakai bar bawah; seluruh menu lewat burger menu.

**Tab dan breadcrumb.** Tab untuk berpindah bagian dalam satu halaman (mis. Verifikasi | Penerimaan). Breadcrumb menunjukkan posisi (Area / Tab / Detail). Tab yang sedang dibuka dapat dikembalikan lewat tautan.

**Portal eksternal.** Tanpa sidebar atau menu internal: bar atas berisi logo sekolah, nama aplikasi, dan tombol **Selesai/Keluar**.

## Spesifikasi Layar per Peran

Semua layar mengikuti pola umum (memuat, kosong, terkunci, daftar, galat). Deskripsi di bawah berisi urutan konten dari atas ke bawah di ponsel; di desktop konten yang sama disusun dua kolom bila disebutkan. Setiap dashboard berfungsi sebagai kotak masuk tugas: kartu tugas dengan angka badge dan tautan langsung.

### Publik dan akun

- **Landing.** Hero dengan judul, penjelasan satu kalimat, tombol "Masuk"; peta alur singkat (animasi scroll publik); tiga kartu manfaat per peran; FAQ pilihan; kaki halaman kontak Hubin.
- **FAQ.** Kolom pencarian, daftar `accordion` 7-10 item per halaman, paginasi. Hasil kosong memakai `empty`.
- **Verifikasi dokumen.** Hasil besar di tengah: ikon status, nomor surat, status (berlaku, digantikan, dicabut), tanggal terbit. Lembar pengesahan menampilkan daftar penanda tangan dan versi yang ditandatangani masing-masing; QR menunjuk versi final. Dokumen tidak valid: pesan netral tanpa data.
- **Login.** Kartu terpusat: logo sekolah, nama aplikasi, email sekolah, password, tautan "Lupa password". Galat seragam.
- **Atur password dan lupa password.** Halaman dari tautan email: password baru dan konfirmasi, aturan password ditampilkan (minimal 10 karakter, huruf besar dan kecil, angka) dengan indikator kekuatan. Tautan kedaluwarsa menampilkan pesan dan tombol meminta tautan baru.
- **Profil.** Dibuka dari Menu avatar. Data diri, ganti password, dan tombol "Keluar dari semua perangkat" dengan konfirmasi.
- **Notifikasi.** Halaman penuh dari panel notifikasi: daftar `item`, "Tandai semua dibaca", paginasi.

### Siswa

- **Beranda.** Urutan: sapaan; kartu "Langkah kamu sekarang" (status dalam bahasa sederhana, apa yang harus dilakukan, satu tombol); peta alur dengan posisi ditandai; pemberitahuan penting (penolakan dengan catatan, balasan belum diunggah, jadwal sidang); kartu guru pembimbing dan perusahaan bila sudah ada; pintasan ke tahap yang relevan, FAQ pilihan, kontak Hubin. Tanpa pengajuan aktif: hanya satu tombol "Mulai pengajuan PKL".
- **Pengajuan (daftar).** Dua section di satu halaman: "Pengajuan saat ini" (kartu status atau empty state dengan tombol) dan "Riwayat pengajuan". **Form:** Pencarian perusahaan dengan isian otomatis; modal peringatan bila nama mirip perusahaan yang sudah ada; tombol "Perusahaan baru" untuk usulan perusahaan yang belum terdaftar (nama, alamat, telepon, email, nama dan kontak CP) dengan daftar usulan dan statusnya. **Detail:** linimasa status, riwayat tindakan dan catatan penolakan, tombol "Saya sudah menyerahkan surat ke perusahaan" (setelah surat terbit), area unggah surat balasan (aktif setelah tombol itu ditekan), serta tombol batalkan bila belum `sedang_pkl`.
- **Dokumen Saya.** `item` per dokumen (surat pengantar, lembar pengesahan, surat keterangan PKL) dengan nomor, tanggal terbit, dan tombol unduh; surat yang digantikan tampil abu-abu dengan badge "Digantikan" dan surat penggantinya di atasnya.
- **Bimbingan.** Penghitung interaksi di atas (mis. 3/4) dengan batang progres; daftar interaksi berurutan (berkas, keterangan, feedback guru); area unggah di bawah (pdf/doc/docx); tombol "Tandai Bagian Akhir" nonaktif dengan alasan sampai 4 interaksi berbalas.
- **Laporan.** Unggah laporan final hanya PDF (dengan petunjuk mengekspor dari Word); stepper 5-TTD; catatan penolakan menonjol bila ada; area unggah revisi PDF dengan versi berikutnya.
- **Sidang.** Jadwal (tanggal, jam, ruang, penguji), status kesiapan sebagai ceklis, dan langkah bila tidak hadir.
- **Nilai.** "Belum dirilis" dengan posisi sidang; setelah dirilis, nilai akhir besar dengan rincian komponen.

### Wali Kelas

- **Dashboard.** Kartu tugas: jumlah antrean gate; ringkasan jumlah siswa kelas per tahap.
- **Gate TTD.** Daftar `item` dengan checkbox, tombol "Setujui yang dipilih" (panel ringkasan), tombol tolak per baris yang membuka dialog catatan (minimal 10 karakter, penghitung karakter).
- **Monitoring.** Daftar siswa kelas sendiri, baca saja, dengan kotak cari dan filter tahap berupa chip (Draft & Verifikasi, Menunggu TTD Walas, Surat & Balasan, Sedang PKL, Selesai, Tidak berlanjut) beserta jumlahnya. Ketuk baris membuka detail siswa baca-saja.

### Guru Pembimbing

- **Dashboard.** Kartu tugas: feedback tertunggak, ACC menunggu, link penilaian belum dibuat, surat tugas visitasi aktif.
- **Bimbingan.** Daftar siswa dengan penghitung interaksi dan penanda respons tertunda. **Detail:** unggahan siswa dengan Pratinjau PDF atau unduh berkas asli untuk Word, kolom feedback, tombol "ACC Laporan Final" (nonaktif dengan alasan sebelum Bagian Akhir).
- **Surat Tugas** `[tab: Pembimbing | Visitasi]`. Pembimbing: `item` surat tugas per perusahaan dengan daftar siswa dan badge Berlaku/Digantikan, tombol unduh. Visitasi: surat berlaku dengan sisa waktu, area unggah gambar dokumentasi; surat kedaluwarsa tampil nonaktif dengan alasan.
- **Penilaian (Industri).** Daftar per perusahaan + jurusan dengan status jendela, tombol buat/terbitkan ulang tautan, tombol salin tautan, dan tombol "Cetak formulir" per siswa.

### Kepala Program

- **Dashboard.** Bento metrik M3 dan M6 (Macet dan Menunggu verifikasi sebagai anchor), daftar To-do (verifikasi menunggu, balasan perusahaan baru, perlu plotting, antrean TTD 2, nilai siap difinalkan), dan daftar macet di sampingnya.
- **Pengajuan.** Satu tabel pengajuan jurusan (Nama, NIS, Kelas, Perusahaan, Status, Aksi). Menu `⋯` per baris: Detail (dialog data siswa, perusahaan termasuk CP, dan kuota), Setujui/Tolak saat verifikasi, Terima/Tolak/Tidak ada balasan saat penerimaan, dan Tandai mundur saat sedang PKL. Tanpa tab.
- **Plotting.** Satu halaman dua bagian: tabel perusahaan (nama, jumlah siswa jurusan, guru pembimbing lewat pencarian) dan daftar guru dengan jumlah siswa. Tidak ada batas per guru; kuota perusahaan (default 6) membatasi.
- **Surat Tugas.** Tabel surat tugas pembimbing dan visitasi dengan dialog detail (nomor, perusahaan, guru, daftar siswa, status, unduh). Form visitasi tetap.
- **Laporan.** Satu tabel laporan jurusan (siswa, perusahaan, status peran + status). Hanya baris di langkah 2 yang punya menu aksi: Detail (lihat/unduh laporan), Revisi (dialog catatan), Verifikasi (konfirmasi kata sandi). Baris lain menampilkan tanda "—".
- **Sidang** `[tab: Siswa | Jadwal]`. Tab Siswa: tabel siswa dengan nilai, status, dan menu aksi sesuai status (jadwalkan, geser jadwal, tandai tidak hadir, sidang ulang, finalkan, rilis, buka kunci, cetak). Tab Jadwal: tombol "Buat jadwal" untuk menetapkan beberapa siswa ke satu sesi (tanggal, jam, ruang, penguji) sekaligus, tabel sesi (hari/sesi, tanggal, jumlah siswa, penguji, penanda bentrok), dan halaman detail sesi dengan urutan siswa yang bisa digeser.
- **Penilaian** `[tab: Formulir | Skema Penilaian]`. Hanya jurusan jabatan Kaprog yang dapat dikelola; jurusan tempat ia hanya guru pembimbing tidak muncul. Tab Formulir berupa tabel (Judul, Asesor, Add-on, Status, Aksi: Lihat, Duplikat, Edit, Hapus); Edit membuka halaman editor, Lihat membuka pratinjau cetak di tab baru, Edit/Hapus nonaktif saat formulir terkunci atau template.
- **Detail siswa.** Linimasa lengkap, perusahaan, guru, laporan, nilai, dokumen, riwayat tindakan, dan tombol "Cetak formulir penilaian".

### Hubin

- **Dashboard.** Kartu metrik M3 dan M6, daftar macet, kartu tugas operasional: signer belum terverifikasi, step eksternal macet, surat pengantar menunggu terbit.
- **Master Data** `[tab: Perusahaan | Signer Industri | Penguji | Akademik | Usulan]`. Resolver duplikat dengan perbandingan berdampingan, impor dengan laporan baris gagal, verifikasi signer, master jurusan/kelas/penugasan Walas, Kaprog, guru (termasuk penugasan pengganti sementara). Tab Usulan meninjau usulan perusahaan dari siswa: setujui membuat Perusahaan + Periode aktif, tolak dengan catatan.
- **Akun** `[tab: Siswa | Guru & Staf]`. CRUD, kirim ulang tautan atur password, impor.
- **Tahun Ajaran** `[tab: Impor | Tahun Ajaran]`. Impor siswa dengan laporan baris gagal (impor ulang memperbarui data siswa yang sudah ada), nonaktifkan akun, serta daftar tahun ajaran dengan tanggal rencana PKL dan kunci periode (satu tahun ajaran = satu periode PKL).
- **Persuratan** `[tab: Surat Pengantar | Surat Keterangan]`. Daftar kelompok surat pengantar siap terbit (maks. 6 siswa per surat), penerbitan, pembatalan dan terbit ulang dengan alasan; Surat Keterangan untuk siswa yang nilainya dirilis. Banner bila scan TTD Kepsek belum ada.
- **Tindak Lanjut** `[tab: Step Eksternal Macet | Fallback TTD | Link Eksternal]`. Kirim ulang satu klik; unggah bukti TTD basah (`attachment`) dengan alasan wajib; cabut dan terbitkan ulang beralasan.
- **FAQ.** CRUD dan status terpublikasi, tabel datar.
- **Laporan** `[tab: Ekspor Akreditasi | Audit Log]`. Ekspor: pilih periode lalu unduh Excel langsung; audit: tabel dengan filter.
- **Detail siswa.** Sama seperti Kaprog, lintas jurusan.
- **Pengaturan.** Formulir per kelompok: batas macet, kuota default, masa berlaku tautan dan OTP, durasi slot sidang, masa berlaku visitasi, format nomor per jenis surat, dan unggah scan TTD Kepsek dengan pratinjaunya.

### Kepala Sekolah

- **TTD.** Ponsel utama. Daftar laporan menunggu sebagai `item` dengan checkbox; ketuk membuka Pratinjau PDF dengan versi; tombol utama menempel di bawah ("Tanda tangani N laporan") membuka panel ringkasan dan konfirmasi password; hasil per laporan ditampilkan sesudahnya (berhasil dan gagal beserta alasan).
- **Riwayat.** Daftar laporan yang sudah disahkan.
- **Dashboard.** Ringkasan jumlah menunggu.

### Portal eksternal

Layout minimal satu kolom (maks. 720px; matriks penilaian boleh melebar dengan gulir mendatar), tanpa menu internal, tombol Selesai/Keluar selalu terlihat.

- **Verifikasi.** `input-otp` untuk OTP email; galat seragam.
- **Penguji: daftar sidang.** Sidang yang ditugaskan dengan penanda sudah/belum dinilai.
- **Penguji: form nilai.** Profil singkat siswa, pembuka laporan baca-saja, form berbentuk Bagian → Butir (termasuk Alokasi Waktu bila aktif), tombol "Simpan & selesaikan" yang langsung membawa ke siswa berikutnya.
- **Penanda tangan.** Daftar semua laporan menunggu, Pratinjau PDF dan versi, setujui atau tolak dengan catatan wajib, aksi satuan atau massal dengan panel ringkasan.
- **Penilaian industri.** Matriks penilaian, hanya siswa yang belum dinilai; progres menempel di atas; submit mengunci per siswa.
- **Tautan tidak valid.** Pesan netral dan tombol meminta tautan baru.
- **Selesai.** Penutup singkat; sesi berakhir.

## Dokumen Cetak

Dokumen cetak mengikuti kop dan gaya dokumen sekolah. Tata letak mengacu pada contoh asli di bagian Overview (surat pengantar, surat tugas visitasi, formulir penilaian RPL dan DKV). Logo di kop memakai `@docs/school-assets/images/logo-smkn1-kota-bekasi.png`. Bila ada selisih antara dokumen ini dan contoh asli, contoh asli yang menang.

**Aturan umum**

- Ukuran A4 potret, hitam di atas putih (`print-ink` di atas `print-paper`), font serif (`print-title`, `print-body`, `print-small`). Tidak bergantung pada warna agar terbaca saat difotokopi.
- Surat resmi memuat: kop sekolah, **nomor surat**, isi, blok tanda tangan, dan **QR verifikasi** (PRD BR-19) dengan teks kecil "Pindai untuk memverifikasi keaslian dokumen" dan nomor surat di bawahnya.
- Blok tanda tangan Kepsek memuat nama, pangkat, NIP, dan scan tanda tangan yang diunggah Hubin.
- Tidak ada elemen interaktif atau tautan bergantung warna. Halaman bernomor "Halaman X dari Y" untuk dokumen lebih dari satu halaman.
- Nama jurusan di semua dokumen memakai satu nama resmi sesuai surat sekolah.

**Per dokumen**

| Dokumen                   | Isi dan tata letak                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| ------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Surat pengantar           | Mengikuti contoh asli. Bagian atas: nomor, lampiran, perihal, tempat dan tanggal; "Kepada Yth" nama dan alamat perusahaan. Isi: paragraf permohonan, tabel enam baris (NO, NAMA, NIS, KOMP. KEAHLIAN, KET berisi alamat dan nomor HP siswa; baris kosong tetap tampil), rencana pelaksanaan sesuai periode, penutup, tanda tangan Kepsek, QR                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| Surat tugas pembimbing    | Per guru per perusahaan: nama guru, perusahaan, tabel siswa (nama, NIS, kelas, jurusan; jumlah mengikuti kuota perusahaan, default 6), periode, QR. Surat baru hasil terbit ulang memuat daftar terkini                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| Surat tugas visitasi      | Mengikuti contoh asli. Nama guru, perusahaan tujuan, masa berlaku (default 7 hari, sampai 23.59 WIB hari terakhir), QR                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   |
| Lembar pengesahan laporan | Judul laporan, identitas siswa. Tabel lima penanda tangan (Guru, Kaprog, Pembimbing industri, Kepala industri, Kepsek): nama, jabatan, tanggal, **versi berkas yang ditandatangani**, penanda "TTD basah oleh Hubin" bila fallback. QR menunjuk versi final                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
| Surat keterangan PKL      | Identitas siswa, perusahaan, periode, nilai akhir bila disertakan kebijakan sekolah, nomor, QR, tanda tangan Kepsek                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| Formulir penilaian        | Mengikuti formulir sekolah (RPL dan DKV). Judul "Formulir Penilaian Prakerin" dan nama jurusan. Identitas peserta: nama, NIS, NISN, kelas, nomor absen. Tabel tempat prakerin: nama institusi, waktu pelaksanaan awal dan akhir, lama prakerin. Pimpinan industri, **NIK sebagai garis isian kosong**, pembimbing sekolah, NIP. Tabel "Pelaksanaan praktik kerja industri meliputi": kolom NO, Kompetensi atau Capaian, Nilai (dengan subkolom Alokasi Waktu hanya bila opsi aktif, lalu Nilai), dan KET. Baris bagian bernomor Romawi, butir bernomor Arab, teks penjelas bagian tampil sebagai baris tanpa isian. Catatan dan tabel Kehadiran (Sakit, Izin, Tanpa Keterangan; Jumlah; KET) hanya bila opsi aktif. Blok tanda tangan Pembimbing Industri. Nilai yang sudah masuk terisi; sisanya kosong |
| Daftar hadir sidang       | Per jadwal: identitas siswa, penguji, waktu, ruang; kolom tanda tangan hadir                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| Berita acara sidang       | Per jadwal: identitas, waktu, ruang, penguji, ringkasan hasil, kolom tanda tangan                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |

**Surat tanpa scan TTD Kepsek.** Penerbitan ditolak sebelum dokumen dibuat (banner di Persuratan), sehingga tidak ada dokumen tanpa tanda tangan Kepsek yang dapat diunduh.

## Aksesibilitas

Target **WCAG 2.2 AA**.

- Kontras teks minimal 4,5:1 (3:1 untuk teks besar dan komponen antarmuka). Token sudah dipilih untuk lolos; verifikasi dengan `npx @google/design.md lint`.
- **Seluruh fungsi dapat dipakai dengan keyboard**, urutan fokus mengikuti urutan visual, fokus terlihat jelas, dialog mengunci fokus lalu mengembalikannya.
- Area sentuh minimal 44px dan jarak antar target 8px.
- Setiap kolom form punya label tersambung, galat dikaitkan ke kolomnya dan diumumkan pembaca layar, dan fokus berpindah ke galat pertama.
- **Warna tidak menjadi satu-satunya penanda.** Status, galat, dan langkah stepper selalu disertai ikon dan teks.
- Konten tetap terbaca pada zoom 200% dan teks dibesarkan di pengaturan perangkat, tanpa gulir mendatar (kecuali tabel lebar dan matriks di dalam wadah gulirnya sendiri).
- Toast dan perubahan status diumumkan lewat wilayah `aria-live`; tidak ada informasi yang hanya muncul sementara.
- Gerak menghormati `prefers-reduced-motion` (lihat Motion).
- Bahasa dokumen diatur `id`. Gambar bermakna punya teks alternatif, dekoratif dikosongkan.
- Tabel data memakai kepala kolom bermakna; saat berubah menjadi kartu di ponsel, nama kolom tetap terbaca sebagai label tiap nilai.
- Pratinjau PDF menyediakan tombol unduh sebagai alternatif bagi pembaca layar.
- Batas waktu (sesi, OTP) diberi peringatan dan dapat diperpanjang tanpa kehilangan isian.

## Do's and Don'ts

- Do pakai `primary` hanya untuk satu aksi utama per layar.
- Don't pakai `tertiary` (merah muda) untuk status atau galat; itu hanya sorotan merek.
- Do selalu tampilkan alasan mengapa tombol nonaktif, sebagai teks di dekat tombol.
- Don't menggantungkan penjelasan penting pada tooltip; tooltip tidak muncul di layar sentuh.
- Do jelaskan keadaan kosong dan terkunci dengan langkah berikutnya.
- Don't menampilkan halaman kosong tanpa penjelasan.
- Do gunakan satu istilah untuk satu konsep sesuai tabel terminologi.
- Don't memakai istilah teknis ("submit", "slot", "queue") pada halaman siswa.
- Do konfirmasi aksi yang tidak bisa dibatalkan dengan ringkasan jumlah dan akibatnya.
- Don't menyelipkan konfirmasi pada aksi rutin yang bisa dibatalkan.
- Do hanya menganimasikan `transform` dan `opacity`, dan hormati `prefers-reduced-motion`.
- Don't pakai gulir halus dan animasi scroll di area kerja internal.
- Do pertahankan kontras AA dan area sentuh 44px.
- Don't mencampur sudut tajam dan membulat dalam satu layar atau memakai lebih dari dua ketebalan font dalam satu layar.
- Do rujuk aset sekolah lewat jalur yang ditetapkan, jangan menyalin logo ke banyak tempat.
- Don't menyalin angka warna ke komponen; selalu pakai token.
