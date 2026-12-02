# Rencana Implementasi M4 — Mesin Surat dan Surat Pengantar

Acuan: `docs/Milestone.md` §M4, `docs/PRD.md` §6.4 (BR-14/15/16/17/19, AC-16/17/21/73), `docs/TRD.md` §2.1 (AC-15), §6.4 butir 5 & 17, §9.2, §11.1–11.4, `docs/DESIGN.md` (Persuratan, Dokumen Saya, Verifikasi, Dokumen Cetak), `docs/school-assets/documents/contoh-surat-pengantar-pkl.pdf`.

Status awal: `current = 3`. M4 harus menutup **AC-15, AC-16, AC-17, AC-21, AC-73** + AC lokal `M4.1-1..4`, `M4.2-1..5`, `M4.3-1..2`. Prasyarat: Gerbang M3 hijau.

---

## 0. Aset yang sudah ada (jangan dibuat ulang)

| Sudah ada                                                                                                       | Lokasi                                                                                                                   |
| --------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| Formatter nomor + validasi token                                                                                | `app/Services/Documents/LetterNumberFormatter.php`                                                                       |
| Tabel `letters`, `letter_items`, `letter_documents`, `letter_number_sequences`, `introduction_groups(+members)` | `database/migrations/2026_01_01_000003_create_application_tables.php`                                                    |
| Model `Letter`, `LetterItem`, `LetterNumberSequence`, `IntroductionGroup`, `IntroductionGroupMember` + factory  | `app/Models`, `database/factories`                                                                                       |
| Enum `LetterType`, `LetterStatus`                                                                               | `app/Enums`                                                                                                              |
| Penghitung bersama + `SetLetterCounter`                                                                         | `app/Actions/Letter/SetLetterCounter.php`                                                                                |
| Unggah scan TTD Kepsek                                                                                          | `app/Actions/Settings/UploadPrincipalSignature.php`, kunci `settings.principal_scan_file_id`                             |
| Format nomor dari settings                                                                                      | `config/settings.php` (`letter_number_format.{pengantar,tugas,keterangan}`)                                              |
| File privat/streaming                                                                                           | `app/Services/Files/FileStore.php`, `FileStreamer.php`, `FileValidator.php`, `config/uploads.php` (`surat` = pdf, 20 MB) |
| Matriks notifikasi                                                                                              | `config/notifications.php` → `letter.cover_issued` (Siswa, A+E)                                                          |
| Permission                                                                                                      | `config/permissions.php` → hubin `letter.issue`, `letter.revoke_reissue`                                                 |
| Menu + slot                                                                                                     | `config/navigation.php` (`/persuratan`, `/dokumen-saya`); `resources/js/components/applications/letter-actions-slot.tsx` |
| Paket                                                                                                           | `barryvdh/laravel-dompdf ^3.1`, `endroid/qr-code ~6.1.3`                                                                 |

**Celah yang harus diisi M4:** `LetterNumberAllocator`, `LetterRenderer`, `QrGenerator`, penulis PDF, template Blade surat, `LetterPolicy`, halaman verifikasi publik, halaman Persuratan Hubin, halaman Dokumen Saya, route/controller/request, tes AC + tes konkurensi, penulisan notifikasi.

---

## 1. Aturan main selama M4

1. **Kepemilikan:** 4.1 = mesin + verifikasi; 4.2 = penerbitan + template `surat-pengantar` + tab Surat Pengantar; 4.3 = Dokumen Saya. Tab **Surat Keterangan** milik 8.1 — 4.2 hanya menyediakan shell halaman bertab, jangan membuat isinya.
2. **Tes terarah saja**: `php artisan test --group=AC-15`, dst. `composer ci:check` hanya di Gerbang M4.
3. **Mutasi status pengajuan** hanya lewat kelas di `app/Actions/Application` (lihat `ApproveByWalas`). 4.2 membuat `MarkIntroductionLetterIssued` di sana; action surat memanggilnya di transaksi yang sama.
4. **Jangan ubah** `FileStore`, `SettingsRepository`, `NotifyEvent`, `LetterNumberFormatter` (milik 1.5). Pakai apa adanya.
5. **Template tetap di kode** (BR-16, KT-27): `resources/views/letters/*.blade.php`, escape `{{ }}`.

---

## 2. Tooling (skill / MCP) per langkah

| Langkah                                                                                     | Alat                                                                                            |
| ------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| Semua penulisan kode                                                                        | `honey` (default full) — diff minimal, tanpa kode spekulatif                                    |
| Desain `LetterNumberAllocator` / `LetterRenderer` / penulis PDF                             | skil `codebase-design` — satu seam publik per service, dompdf/QrGenerator tidak bocor ke Action |
| UI Persuratan, Dokumen Saya, Verifikasi                                                     | skil `frontend-design`; `docs/DESIGN.md` menang bila berbeda                                    |
| API `barryvdh/laravel-dompdf` (font, `page_text`, chroot), `endroid/qr-code` v6, Inertia v3 | MCP `context7` sebelum menulis service                                                          |
| Verifikasi tampilan Gerbang M4                                                              | screen capture REA; bila tidak tersedia pakai skil `browser`                                    |
| Review diff sebelum gerbang                                                                 | skil `honey-review`                                                                             |
| Setelah gerbang                                                                             | skil `honey-debt` untuk memanen `shortcut:`                                                     |

---

## 3. Task 4.1 — Mesin surat, nomor, QR, verifikasi publik

### 3.1 Service (milik 4.1, di `app/Services/Documents/`)

**`LetterNumberAllocator`** — satu-satunya tempat nomor diambil.

```php
// single letter
public function next(int $academicYearId, string $numberKind, ?int $number = null, string $suffix = ''): LetterNumber
// series: satu nomor induk, beberapa sisipan, penghitung maju satu kali
public function series(int $academicYearId, string $numberKind, ?int $number, list<string> $suffixes): list<LetterNumber>
// untuk 4.2: pastikan nomor hasil format belum dipakai
public function assertUnused(int $academicYearId, string $letterNumber): void
```

`LetterNumber` = DTO kecil `{sequence_no:int, sequence_suffix:string, letter_number:string}`.

Aturan:

- `SELECT … FOR UPDATE` baris `letter_number_sequences` untuk `$academicYearId` (buat `last_number = 0` bila belum ada). **Wajib dipanggil di dalam transaksi penerbitan.**
- `$number === null` → `last_number + 1`, majukan penghitung.
- `$number > last_number` → majukan penghitung ke `$number`.
- `$number < last_number` → boleh hanya bila hasil format + sisipan unik; penghitung **tidak** mundur.
- Format dibaca dari `settings.letter_number_format.{kind}`; `keterangan` placeholder `BELUM-DIISI/...` → tolak 422.
- `letter_number` sudah ada di tahun ajaran itu → `ValidationException` 422 (tanpa memakai nomor).
- Nomor induk eksplisit yang lebih besar memajukan penghitung (M4.2-5).

**`QrGenerator`** — `dataUri(string $url): string` (PNG data URI, `endroid/qr-code`).

**`LetterRenderer`** — `render(string $view, array $data): string` (byte PDF).

- dompdf: A4 potret, hitam-putih, font **Liberation Serif** terdaftar, `page_text` "Halaman X dari Y".
- Menerima `qrDataUri` dan path scan TTD; tidak membaca DB sendiri.
- Prasyarat aset: TTF Liberation Serif di `resources/fonts/`, logo dari `docs/school-assets/images/logo-smkn1-kota-bekasi.png` disalin ke `resources/images/`. Catat sebagai langkah pertama 4.1.

**`LetterPdfWriter`** — `write(string $pdf, User $issuer): File`.

- Tulis byte ke berkas sementara, bungkus `new UploadedFile($tmp, 'surat.pdf', 'application/pdf', null, true)`, lalu `FileStore::store(..., FileCategory::Surat, $issuer)`. **Tidak mengubah `FileStore`.** `// shortcut:` bila kelak ada `storeContents()` di 1.5.

**`PrincipalProfile`** (resolver) — `current(): array{name, rank_title, nip, signature_file_id}` dari user ber-role `kepala_sekolah` + `staff_profiles` + `settings.principal_scan_file_id`. Tidak ada Kepsek / scan → 422 dengan pesan arahan (BR-17).

### 3.2 Template dasar

- `resources/views/letters/_kop.blade.php` — kop KT-27 (Milestone §1.3), logo kiri.
- `resources/views/letters/_signature.blade.php` — blok Kepsek (nama, pangkat, NIP), scan TTD, QR + teks "Pindai untuk memverifikasi keaslian dokumen".
- 4.1 **tidak** membuat `surat-pengantar` (milik 4.2) atau template tugas (milik 5.2/5.4).

### 3.3 Verifikasi publik

- `app/Http/Controllers/Public/LetterVerificationController.php` → `__invoke(string $token)`.
- Route di `routes/public.php`: `GET verifikasi/{token}` name `verification.show`, middleware `throttle:60,1`.
- Cari `letters.verification_token_hash = hash('sha256', $token)`. Ketemu → `{found: true, number, status, issued_at}`; tidak → `{found: false}` dan pesan netral identik (AC-17).
- Halaman `resources/js/pages/public/verification.tsx` memakai `PublicLayout` (DESIGN: hasil besar di tengah; tidak valid = pesan netral tanpa data).

### 3.4 Policy

- `app/Policies/LetterPolicy.php`: `view`/`download` — Siswa hanya surat yang memuat pengajuannya (`letterItems.application.student.user_id`), Hubin semua, staf sesuai cakupan `VisibleTo`. Dipakai controller unduh di 4.2/4.3.

### 3.5 Tes

| Grup     | Isi                                                                                                                                                                         |
| -------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `AC-15`  | dua penerbitan berurutan/bersamaan menghasilkan nomor berbeda; `tests/Concurrency/LetterIssueConcurrencyTest.php` (grup `concurrency`, dua proses, bukan `RefreshDatabase`) |
| `AC-17`  | token tidak valid → halaman netral tanpa data; token valid → nomor/status/tanggal                                                                                           |
| `M4.1-1` | 270+a, 528+1, 528 tanpa sisipan (pakai `LetterNumberFormatter`)                                                                                                             |
| `M4.1-2` | renderer melempar → transaksi rollback, `letters` kosong, `last_number` tidak berubah                                                                                       |
| `M4.1-3` | tahun ajaran baru mulai dari 1, tidak tabrakan unik                                                                                                                         |
| `M4.1-4` | pengantar, tugas, keterangan berturut-turut → 1, 2, 3                                                                                                                       |

---

## 4. Task 4.2 — Penerbitan surat pengantar

### 4.1 Actions (`app/Actions/Letter/`)

**`IssueIntroductionLetter`** — satu kelompok atau seri.

- Urutan di dalam satu `DB::transaction`:
    1. **BR-17 lebih dulu**: `PrincipalProfile` / `settings.principal_scan_file_id` kosong → 422 sebelum nomor diambil (AC-16).
    2. Kunci kelompok (`introduction_groups` `lockForUpdate`), validasi `letter_id IS NULL`, `closed_at` boleh terisi untuk kelompok 6, anggota 1..6.
    3. `LetterNumberAllocator::next()` / `series()`; `assertUnused()` per nomor.
    4. `LetterPdfWriter` + `Letter` (`pdf_file_id`, `principal_signature_file_id`, `issued_at`, `issued_by`, `verification_token_hash`) + `LetterItem` per anggota + `group.letter_id`.
    5. `MarkIntroductionLetterIssued` (di `app/Actions/Application`) → status `surat_pengantar_terbit` + `application_histories` + audit.
    6. `NotifyEvent::dispatch('letter.cover_issued', …)` ke siswa.
- **Seri**: `series()` sekali, sisipan `a/b/c`; penghitung maju satu nomor (M4.2-4).
- **Nomor manual**: diteruskan dari dialog; bisa mundur tanggal dengan sisipan baru; nomor terpakai → 422 tanpa memakai (M4.2-5). Perubahan dari usulan dicatat audit.

**`CancelAndReissueLetter`** — alasan wajib; surat lama `digantikan` + `replaced_by_letter_id`; surat baru bernomor baru; `group.letter_id` pindah ke surat baru; audit + notifikasi.

**`MarkIntroductionLetterIssued`** (`app/Actions/Application/`) — setter status sah satu-satunya.

### 4.2 Template `surat-pengantar.blade.php` (milik 4.2)

Ikuti Milestone §1.4 + contoh asli: Nomor, Lamp, Perihal, "Bekasi, {tanggal}", Kepada Yth nama+alamat perusahaan, paragraf permohonan, tabel **6 baris tetap** (NO, NAMA, NIS, KOMP. KEAHLIAN, KET = alamat / nomor HP; baris kosong tetap tampil), rencana pelaksanaan `"{bulan tahun mulai} s.d {bulan tahun selesai}"` dari rentang tanggal Tahun Ajaran (satu tahun ajaran = satu periode PKL), penutup, blok Kepsek (`staff_profiles`), QR.

### 4.3 HTTP + UI

- `Hubin\PersuratanController@index` → shell `hubin/persuratan/index.tsx` (tab Surat Pengantar milik 4.2; tab Surat Keterangan resmi milik 8.1 — sediakan slot, jangan isi).
- `Hubin\IntroductionLetterController` (`store`, `storeSeries`, `cancel`).
- Route di `routes/internal.php`:
    - `can:letter.issue` → `GET persuratan`, `POST persuratan/surat-pengantar`, `POST …/seri`
    - `can:letter.revoke_reissue` → `POST persuratan/surat-pengantar/{group}/batalkan`
    - `GET dokumen/{letter}/unduh` (policy `LetterPolicy@view`) → stream `FileStreamer`.
- Request: `IssueIntroductionLetterRequest` (`number` opsional int, `suffix` opsional 1–3 `[a-z0-9]`, `group_ids[]`), `CancelLetterRequest` (`reason` wajib).
- Komponen: `surat-pengantar-tab.tsx`, `issue-letter-dialog.tsx` (Nomor urut + Sisipan terisi usulan, tombol "Terbitkan serangkaian"), `cancel-letter-dialog.tsx`, banner scan + tombol ke Pengaturan (tombol terbit nonaktif + alasan).
- Jalankan `composer wayfinder` setelah menambah route.

### 4.4 Tes

| Grup     | Isi                                                                                                                |
| -------- | ------------------------------------------------------------------------------------------------------------------ |
| `AC-16`  | tanpa scan → 422, `letters`/`last_number` tak berubah; setelah unggah → terbit                                     |
| `AC-21`  | susulan → surat baru bernomor baru, surat lama tidak berubah                                                       |
| `AC-73`  | 7 siswa lolos gate → pembagian >1 kelompok, tiap surat ≤6                                                          |
| `M4.2-1` | PDF memuat nomor, 6 baris (kosong tetap ada), KET alamat+HP, nama jurusan resmi, rencana pelaksanaan, scan TTD, QR |
| `M4.2-2` | nama/pangkat/NIP dari `staff_profiles`                                                                             |
| `M4.2-3` | batal → surat lama `digantikan`; halaman verifikasi menampilkan status itu                                         |
| `M4.2-4` | seri 3 kelompok → `0270.a/b/c`, penghitung +1                                                                      |
| `M4.2-5` | nomor terpakai → 422 tanpa nomor terpakai; `0528.1` lebih rendah diterima                                          |

---

## 5. Task 4.3 — Dokumen Saya (siswa)

- `app/Http/Controllers/Student/DocumentController@index` → route `GET dokumen-saya` name `documents.index` (`auth`,`active_role`; query hanya milik siswa yang login).
- Sumber `item` (baca tabel saja):
    - surat pengantar → `letters` bertipe `pengantar` lewat `letter_items` → `applications` siswa;
    - lembar pengesahan → `reports` (dibuat 6.2);
    - surat keterangan → `letters` bertipe `keterangan` (dibuat 8.1).
- `resources/js/pages/student/documents/index.tsx`: nomor, tanggal terbit, tombol unduh; `digantikan` tampil abu-abu + badge, pengganti di atas.
- Unduh lewat `GET dokumen/{letter}/unduh` (policy 4.1).

| Grup     | Isi                                |
| -------- | ---------------------------------- |
| `M4.3-1` | objek siswa lain → 404             |
| `M4.3-2` | surat terbit langsung terunduh PDF |

---

## 6. Gerbang M4 (sekali, di ujung)

1. `composer ci:check` hijau (termasuk `app:ac-coverage` yang kini menuntut AC-15/16/17/21/73).
2. Screen capture REA / `browser`: Persuratan Hubin (banner scan, daftar kelompok, dialog batalkan), Dokumen Saya (berlaku + digantikan), verifikasi QR (valid + tidak valid), PDF surat pengantar dibandingkan contoh asli.
3. Naikkan `config/ac-milestones.php → current = 4`.
4. `honey-debt` → panen `shortcut:`.
5. Baru M5 boleh dimulai.

---

## 7. Urutan eksekusi

1. Prasyarat aset: TTF Liberation Serif, logo `resources/images/`, cek `dompdf`/`endroid` via MCP `context7`.
2. 4.1: `LetterNumberAllocator` (+ unit test) → `QrGenerator` → `PrincipalProfile` → `LetterRenderer` + `_kop`/`_signature` → `LetterPdfWriter` → verifikasi publik → tes AC-15/17 + M4.1-*.
3. 4.2: `MarkIntroductionLetterIssued` → `IssueIntroductionLetter` → `CancelAndReissueLetter` → template → controller/route/request → UI → tes AC-16/21/73 + M4.2-*.
4. 4.3: controller/route → UI → tes M4.3-*.
5. Gerbang M4.

---

## 8. Risiko & keputusan terbuka

- **Font Liberation Serif** belum ada di repo. Tanpa TTF, dompdf memakai fallback dan tata letak menyimpang. Sediakan file, daftarkan sekali di `LetterRenderer`.
- **PDF di dalam transaksi**: `letters.pdf_file_id` NOT NULL memaksa render sebelum insert. Ukur durasi; surat kecil (≤6 baris) harus ≪ 1 dtk. Bila gagal → rollback termasuk penghitung (M4.1-2).
- **Kepala Sekolah** ditentukan dari user ber-role `kepala_sekolah`; bila tidak ada, tolak 422 dengan arahan. Konfirmasi apakah nama diambil dari `users.name` (asumsi).
- **Rencana pelaksanaan** memakai `academic_years.starts_on/ends_on` (PRD: satu tahun ajaran = satu periode PKL). Verifikasi ke contoh asli saat 4.2.
- **`keterangan`** formatnya placeholder (OQ-4); penerbitan ditolak sampai Hubin mengisi format asli.
- **Nomor mundur + sisipan**: pastikan `assertUnused` memakai `letter_number` hasil format, bukan `sequence_no`, agar `0528` dan `0528.1` sah berdampingan.
- **Dokumen Saya** hanya membaca `reports`/`letters`; pembuatan lembar pengesahan (6.2) dan surat keterangan (8.1) tidak boleh dibangun di 4.3.
- **OQ-5/OQ-7** (kode pos kop, redaksi kalimat tujuan) masih terbuka; template memakai contoh asli sampai sekolah mengonfirmasi.
