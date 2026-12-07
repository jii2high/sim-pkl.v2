# PRD: Sistem Informasi Manajemen PKL SMKN 1 Kota Bekasi (v6)

**Status**: Draf untuk persetujuan Product Owner.
**Lingkup dokumen**: hanya kebutuhan produk, yaitu perilaku yang dapat dilihat dan diuji pengguna. Kebutuhan frontend (library, komponen UI, tampilan tiap halaman) ada di `DESIGN.md`. Kebutuhan sistem (arsitektur, stack, keamanan teknis, penyimpanan, operasional) ada di `TRD.md`. Skema basis data ada di `schema.sql`.
**Cakupan rilis**: seluruh fitur di dokumen ini adalah bagian dari MVP.
**Konvensi**: `BR-xx` = aturan bisnis, `AC-xx` = acceptance criteria (Given/When/Then). ID tidak dipakai ulang dan tidak harus berurutan. ID yang dihapus tidak digantikan. ID baru ditambahkan di akhir deret (BR-96 dst., AC-72 dst.). BR hanya untuk aturan bisnis; perilaku sistem dan keamanan ada di `TRD.md`, perilaku UI di `DESIGN.md`.

---

## 1. Masalah, Tujuan, Metrik Sukses

**Masalah**

- Siswa tidak tahu posisi pengajuan PKL-nya.
- Kaprog melacak verifikasi dan plotting lewat Excel.
- Hubin membuat surat satu per satu.
- Kepsek jarang di sekolah sehingga TTD menahan laporan.
- Penguji dan pembimbing industri menilai di kertas, lalu data diketik ulang.

**Tujuan**
Satu sistem untuk alur pengajuan → persuratan → bimbingan → pengesahan laporan (5-TTD) → sidang → penilaian akhir → surat keterangan PKL, dengan status per peran, pemberitahuan, dan jejak audit. Dokumen fisik hanya dipakai di titik yang memang wajib.

**Metrik** (tampil di dashboard Kaprog untuk jurusannya dan Hubin untuk seluruh sekolah)

| ID  | Metrik                                                 | Target                                  |
| --- | ------------------------------------------------------ | --------------------------------------- |
| M3  | Jumlah pengajuan/laporan macet (definisi di Glosarium) | X = 10 hari kerja (dapat dikonfigurasi) |
| M6  | Jumlah pengajuan dan laporan per status                | Informasi, tanpa target                 |

Skala: ±1.752 siswa aktif. Siswa dan Kepsek dominan memakai ponsel.

## 2. Ruang Lingkup dan Non-Goals

**Dalam lingkup (MVP)**: akun dan sesi, master data dan pengaturan, pengajuan sampai penerimaan, persuratan, plotting guru dan surat tugas, bimbingan, pengesahan 5-TTD dan portal eksternal, Formulir dan Skema Penilaian, sidang, penilaian industri, nilai akhir, surat keterangan PKL, visitasi, impor Tahun Ajaran, notifikasi, dashboard dan monitoring, ekspor akreditasi, landing dan FAQ.

**Di luar lingkup**: jurnal/absensi harian, WhatsApp Business API (hanya tautan `wa.me` manual), pengelolaan MoU/mitra, rollback rantai TTD, pengecualian libur nasional pada hitungan hari kerja, penilaian oleh pembimbing sekolah, pengganti jabatan berbatas waktu (Plt), pratinjau berkas Word, push notification, pencarian global lintas data, kenaikan kelas otomatis, arsip dan impor data historis, layar backup/pemulihan/kegagalan teknis (dikelola di luar aplikasi, lihat `TRD.md`).

## 3. Peran dan Hak Akses

| Peran                        | Akses                          | Fungsi utama                                                                                                                                                                       |
| ---------------------------- | ------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Siswa                        | Akun                           | Mengajukan PKL, mengunggah balasan, bimbingan, laporan, memantau pengesahan, melihat sidang, nilai, dan dokumen                                                                    |
| Wali Kelas (Walas)           | Akun, bisa rangkap             | TTD gate pengajuan, monitoring kelas (baca saja)                                                                                                                                   |
| Guru Pembimbing              | Akun, bisa rangkap             | Bimbingan, ACC laporan final (TTD 1), membuat link penilaian industri, melihat surat tugas dan visitasi                                                                            |
| Kaprog                       | Akun, bisa rangkap             | Verifikasi, penerimaan, tandai mundur, plotting, surat tugas dan visitasi, TTD 2, jadwal sidang, Formulir dan Skema Penilaian, finalisasi dan rilis nilai, buka kunci nilai sidang |
| Hubin                        | Akun, panel admin              | Master data, akun, surat, FAQ, pengaturan, scan TTD Kepsek, ekspor, tindak lanjut eksternal, penugasan staf                                                                        |
| Kepala Sekolah               | Akun, mobile                   | TTD 5 (satuan/massal)                                                                                                                                                              |
| Penguji Eksternal            | Tautan + OTP email, tanpa akun | Mengisi nilai sidang                                                                                                                                                               |
| Pembimbing & Kepala Industri | Tautan + OTP email, tanpa akun | TTD 3/4 dan penilaian industri                                                                                                                                                     |

Akun Hubin pertama dibuat di luar aplikasi; akun lain dibuat atau diimpor Hubin di aplikasi.

**Matriks aksi utama** (✓ = boleh, ✓* = terbatas pada cakupan data peran itu, kosong = ditolak)

| Aksi                                                                                   | Siswa        | Walas          | Guru           | Kaprog | Hubin | Kepsek |
| -------------------------------------------------------------------------------------- | ------------ | -------------- | -------------- | ------ | ----- | ------ |
| Buat/batalkan pengajuan sendiri                                                        | ✓*           |                |                |        |       |        |
| Tandai surat sudah diserahkan ke perusahaan, unggah surat balasan                      | ✓*           |                |                |        |       |        |
| Verifikasi/terima/tolak pengajuan                                                      |              |                |                | ✓*     |       |        |
| Tandai siswa mundur                                                                    |              |                |                | ✓*     |       |        |
| TTD gate                                                                               |              | ✓*             |                |        |       |        |
| Plotting guru, surat tugas pembimbing dan visitasi                                     |              |                |                | ✓*     |       |        |
| Unggah bimbingan                                                                       | ✓*           |                |                |        |       |        |
| Feedback bimbingan, ACC final                                                          |              |                | ✓*             |        |       |        |
| Unggah dokumentasi visitasi                                                            |              |                | ✓*             |        |       |        |
| TTD 2                                                                                  |              |                |                | ✓*     |       |        |
| TTD 5                                                                                  |              |                |                |        |       | ✓      |
| Terbitkan surat pengantar dan surat keterangan PKL; batalkan dan terbitkan ulang surat |              |                |                |        | ✓     |        |
| Upload scan TTD Kepsek                                                                 |              |                |                |        | ✓     |        |
| Fallback TTD basah (bukti TTD basah atas nama penanda tangan)                          |              |                |                |        | ✓     |        |
| Cabut dan terbitkan ulang tautan eksternal (Hubin wajib alasan)                        |              |                | ✓*             | ✓*     | ✓     |        |
| Formulir dan Skema Penilaian                                                           |              |                |                | ✓*     |       |        |
| Jadwal sidang, finalisasi dan rilis nilai, buka kunci nilai sidang                     |              |                |                | ✓*     |       |        |
| Buat link penilaian industri                                                           |              |                | ✓*             | ✓*     |       |        |
| Cetak formulir penilaian                                                               |              |                | ✓*             | ✓*     | ✓     |        |
| Pengaturan, master data, akun, penugasan staf, impor Tahun Ajaran, FAQ, ekspor         |              |                |                |        | ✓     |        |
| Lihat audit log                                                                        |              |                |                |        | ✓     |        |
| Lihat detail siswa                                                                     | ✓* (sendiri) | ✓* (baca saja) | ✓* (baca saja) | ✓*     | ✓     |        |

Aksi di luar peran dan cakupan data peran ditolak.

## 4. Glosarium

- **Kelompok surat pengantar**: kumpulan maksimal 6 siswa pada satu perusahaan dan satu periode yang sudah lolos gate Walas; dasar satu surat pengantar.
- **Macet**: pengajuan atau laporan yang tidak berpindah status lebih dari X hari kerja (X di Pengaturan, default 10; BR-22).
- **Legit**: laporan yang sudah menyelesaikan 5-TTD.
- **Selesai**: nilai akhir siswa sudah dirilis. Bukan status pengajuan (BR-47).
- **Pool Siap Sidang**: siswa dengan laporan legit yang belum dijadwalkan sidang.
- **Periode**: periode PKL. Satu Tahun Ajaran memuat satu periode PKL (rentang tanggal rencana dan kunci periode berada pada Tahun Ajaran itu).
- **Formulir Penilaian**: daftar bagian dan butir penilaian per jurusan + periode, diisi penguji atau pembimbing industri.
- **Alokasi Waktu**: kolom angka opsional pada butir Formulir Penilaian (BR-96).
- **Skema Penilaian**: konfigurasi komponen, bobot, dan ambang lulus nilai akhir per jurusan + periode.
- **Surat digantikan**: surat yang dibatalkan karena diterbitkan ulang dengan nomor baru; tetap dapat diverifikasi lewat QR dengan status "digantikan".

## 5. Status dan Transisi

**Status**: `draft`, `menunggu_verifikasi_kaprog`, `menunggu_ttd_walas`, `menunggu_surat_pengantar`, `surat_pengantar_terbit`, `menunggu_balasan_perusahaan`, `sedang_pkl`; cabang: `ditolak_kaprog`, `ditolak_walas`, `rejected`, `tidak_ada_balasan`, `dibatalkan`, `withdrawn`. "Selesai" diturunkan dari nilai akhir yang dirilis (BR-47).

| Dari                               | Ke                            | Pemicu                                                      | Aktor  |
| ---------------------------------- | ----------------------------- | ----------------------------------------------------------- | ------ |
| `draft`                            | `menunggu_verifikasi_kaprog`  | Submit pengajuan                                            | Siswa  |
| `menunggu_verifikasi_kaprog`       | `menunggu_ttd_walas`          | Setujui                                                     | Kaprog |
| `menunggu_verifikasi_kaprog`       | `ditolak_kaprog`              | Tolak dengan catatan                                        | Kaprog |
| `menunggu_ttd_walas`               | `menunggu_surat_pengantar`    | Setujui gate                                                | Walas  |
| `menunggu_ttd_walas`               | `ditolak_walas`               | Tolak dengan catatan                                        | Walas  |
| `ditolak_kaprog` / `ditolak_walas` | `draft`                       | Siswa memperbaiki                                           | Siswa  |
| `menunggu_surat_pengantar`         | `surat_pengantar_terbit`      | Surat terbit                                                | Hubin  |
| `surat_pengantar_terbit`           | `menunggu_balasan_perusahaan` | Siswa menandai surat sudah diserahkan ke perusahaan (BR-94) | Siswa  |
| `menunggu_balasan_perusahaan`      | `sedang_pkl`                  | Terima setelah memeriksa surat balasan (BR-02, BR-94)       | Kaprog |
| `menunggu_balasan_perusahaan`      | `rejected`                    | Perusahaan menolak                                          | Kaprog |
| `menunggu_balasan_perusahaan`      | `tidak_ada_balasan`           | Keputusan manual                                            | Kaprog |
| Sebelum `sedang_pkl`               | `dibatalkan`                  | Siswa membatalkan                                           | Siswa  |
| `sedang_pkl`                       | `withdrawn`                   | Ditandai mundur dengan alasan                               | Kaprog |

Pada status `menunggu_balasan_perusahaan` siswa mengunggah surat balasan perusahaan; unggahan tidak mengubah status, hanya memberi tahu Kaprog (BR-94).

**Status laporan** (dipakai stepper, dashboard, dan pemantauan)

| Status                  | Label                  | Arti                                                                  | Berpindah karena                                                         |
| ----------------------- | ---------------------- | --------------------------------------------------------------------- | ------------------------------------------------------------------------ |
| `menunggu_bagian_akhir` | Belum Bagian Akhir     | Bimbingan belum 4 interaksi berbalas atau Bagian Akhir belum ditandai | Siswa menandai Bagian Akhir (BR-21) → `menunggu_unggah`                  |
| `menunggu_unggah`       | Menunggu laporan final | Bagian Akhir sudah ditandai, laporan PDF belum diunggah               | Siswa mengunggah laporan final (BR-73) → `dalam_pengesahan`              |
| `dalam_pengesahan`      | Dalam pengesahan       | Langkah 1 sampai 5 berjalan                                           | Reject → `menunggu_revisi`; langkah 5 selesai → `legit`                  |
| `menunggu_revisi`       | Menunggu revisi        | Ditolak di langkah K, menunggu siswa mengunggah revisi                | Siswa mengunggah revisi (PDF) → `dalam_pengesahan`, kembali ke langkah K |
| `legit`                 | Sah                    | Seluruh 5-TTD selesai                                                 | Tidak berubah (BR-31)                                                    |

## 6. Modul: Alur, Aturan Bisnis, dan Acceptance Criteria

### 6.1 Akun, Peran, dan Sesi

**Alur.** Hubin membuat atau mengimpor akun. Pengguna menerima email berisi tautan untuk mengatur password, lalu login dengan email sekolah dan memilih peran aktif bila punya lebih dari satu. Pengguna dapat keluar dari perangkat ini atau dari semua perangkat. Sesi, otorisasi, dan keamanan teknis diatur di `TRD.md`.

**Aturan**

- BR-52: Login dengan email sekolah (`@smkn1kotabekasi.sch.id`). Akun baru mengatur password lewat tautan di email (berlaku 24 jam; Hubin dapat mengirim ulang). Akun nonaktif ditolak. Pengguna multi-peran memilih peran aktif per sesi. Lupa password dipulihkan lewat tautan reset di email sekolah (berlaku 30 menit). Aturan password: minimal 10 karakter, mengandung huruf besar, huruf kecil, dan angka; aturan ini ditampilkan di layar.

**Acceptance Criteria**

- AC-09 (BR-52): _Given_ tautan atur password sudah dipakai atau kedaluwarsa, _When_ dibuka, _Then_ tidak berlaku dan pengguna dapat meminta tautan baru.
- AC-10 (BR-52): _Given_ email bukan domain sekolah atau password salah, _When_ login, _Then_ pesan galat sama dan tidak mengungkap apakah akun ada.

### 6.2 Master Data, Pengaturan, dan Tahun Ajaran

**Aturan**

- BR-53: Tahun Ajaran dikelola lewat impor siswa. Impor yang sama dapat diulang: baris dengan NIS yang sudah ada memperbarui data (termasuk kelas, sehingga menjadi kenaikan kelas), baris baru ditambahkan. Hubin menonaktifkan akun siswa lulus atau pindah.
- BR-54: Perusahaan: email/website/telepon harus unik; nama/alamat mirip memunculkan peringatan. Duplikat dapat digabung dengan jejak audit.
- BR-60: Periode yang terkunci menolak pengajuan baru dengan pesan jelas; pengajuan yang sudah berjalan tidak terpengaruh. Periode yang punya data terkait tidak dapat dihapus.
- BR-80: Hubin mengatur nilai konfigurasi lewat halaman Pengaturan: ambang macet (X), kuota default, masa berlaku tautan eksternal dan OTP, durasi slot sidang default, masa berlaku visitasi, dan format nomor per jenis surat (BR-15). Perubahan berlaku ke depan dan tercatat di audit.
- BR-81: Hubin mengelola master akademik: jurusan, kelas, wali kelas per kelas, Kaprog per jurusan, dan guru per jurusan. Cakupan data peran (§3) bergantung padanya. Pengganti sementara (mis. Kaprog berhalangan) dilakukan Hubin dengan mengubah penugasan; setiap perubahan tercatat di audit.
- BR-75: Hubin mengelola data penguji eksternal (nama, instansi, email). Penguji hanya dapat dipilih untuk jadwal sidang bila datanya ada.
- BR-99: Data identitas yang dibutuhkan dokumen sekolah disimpan: siswa (NIS, NISN, nomor absen, kelas, alamat, nomor HP), guru (NIP), jurusan (satu nama resmi mengikuti surat resmi sekolah, mis. "Pengembangan Perangkat Lunak dan GIM", dipakai di semua surat dan formulir). NIK pimpinan industri tidak disimpan; pada cetakan formulir berupa garis isian manual.

**Acceptance Criteria**

- AC-12 (BR-53): _Given_ file impor 100 baris dengan 3 baris tidak valid, _When_ diimpor, _Then_ 97 baris masuk dan 3 baris dilaporkan dengan alasannya.
- AC-13 (BR-54): _Given_ perusahaan dengan email yang sama (beda huruf besar/kecil), _When_ Hubin menyimpan, _Then_ ditolak karena duplikat; nama atau alamat yang mirip hanya memunculkan peringatan.
- AC-14 (BR-60): _Given_ periode terkunci, _When_ siswa submit pengajuan, _Then_ ditolak dengan pesan jelas.
- AC-72 (BR-53): _Given_ siswa dengan NIS yang sudah ada muncul lagi di impor dengan kelas baru, _When_ diimpor, _Then_ data siswa itu diperbarui tanpa membuat siswa ganda.

### 6.3 Pengajuan, Kuota, dan Penerimaan

**Alur.** Siswa mengisi pengajuan (perusahaan dipilih lewat pencarian dengan isian otomatis) → Kaprog memverifikasi → Walas menyetujui gate → Hubin menerbitkan surat pengantar → siswa menyerahkan surat ke perusahaan dan menandainya di aplikasi → siswa mengunggah surat balasan → Kaprog memeriksa balasan dan menerima. Kaprog melihat kuota per perusahaan sebelum memutuskan.

**Aturan**

- BR-01: Maksimal 1 pengajuan aktif per siswa per periode (aktif = selain `rejected`, `withdrawn`, `dibatalkan`, `tidak_ada_balasan`).
- BR-02: Kuota default 6 siswa per perusahaan per periode, lintas jurusan; Hubin dapat mengubahnya per perusahaan per periode. Kuota terpakai = jumlah siswa `sedang_pkl` di perusahaan itu pada periode itu. Bila penerimaan akan melewati kuota, sistem menampilkan peringatan dan Kaprog hanya dapat melanjutkan dengan alasan wajib yang tercatat di audit. Override berlaku untuk satu penerimaan itu saja. Indikator kuota ("Terisi dari N") juga tampil di Verifikasi.
- BR-04: Penolakan (Kaprog/Walas) wajib catatan ≥ 10 karakter; histori tetap terbaca.
- BR-06: Siswa dapat membatalkan pengajuan pada status sebelum `sedang_pkl` (`dibatalkan`). Dari `sedang_pkl`, hanya Kaprog yang dapat menandai siswa mundur (`withdrawn`) dengan alasan wajib, dan tidak dapat setelah nilai akhir siswa dirilis. Akibat mundur: kuota terhitung ulang, bimbingan diarsipkan, penugasan guru berakhir (surat tugas yang sudah terbit tidak diubah), dan pengajuan ulang mulai dari 0.
- BR-07: Signer industri (pembimbing dan kepala industri) wajib individu dengan email aktif terverifikasi; jabatan generik tidak diterima. Perusahaan baru tanpa signer industri boleh berjalan sampai TTD 3; Hubin diberi tahu saat rantai mencapai step 3.
- BR-08: Kontak CP perusahaan disamarkan sampai pengajuan disetujui Kaprog.
- BR-101: Siswa dapat mengusulkan perusahaan yang belum ada di Master Data (nama, alamat, telepon, email, nama dan kontak CP). Usulan tetap `menunggu` sampai Hubin memverifikasi dan tidak menjadi Perusahaan aktif dengan sendirinya; nama yang sama dengan perusahaan terdaftar ditolak agar siswa memilih data induk.
- BR-102: Hubin memverifikasi usulan dari tab Usulan di Master Data. Menyetujui membuat/menyambungkan Perusahaan dan mengaktifkan Periode PKL tahun ajaran berjalan (kuota default berlaku); menolak wajib beralasan (minimal 10 karakter) dan alasannya dibaca siswa. Setiap keputusan tercatat di audit.
- BR-09: Status `menunggu_balasan_perusahaan` yang menggantung dapat diputuskan manual Kaprog menjadi `tidak_ada_balasan`.
- BR-18: Tanggal PKL per siswa disalin dari periode saat penerimaan dan dapat diubah Kaprog.
- BR-85: Siswa dan pihak terkait melihat riwayat tindakan atas pengajuannya (siapa, kapan, keputusan, catatan). Ini terpisah dari audit log yang hanya dilihat Hubin.
- BR-94: Siswa menandai "Saya sudah menyerahkan surat ke perusahaan" pada pengajuan `surat_pengantar_terbit`; pengajuan masuk `menunggu_balasan_perusahaan`. Surat balasan perusahaan hanya dapat diunggah pada status ini. Kaprog diberi tahu saat balasan diunggah, lalu memutuskan: terima (hanya bila surat balasan sudah diunggah), `rejected` (perusahaan menolak), atau `tidak_ada_balasan`.

**Acceptance Criteria**

- AC-18 (BR-01): _Given_ siswa punya pengajuan aktif di periode itu, _When_ membuat pengajuan lain, _Then_ ditolak; setelah yang lama `rejected`, `dibatalkan`, `tidak_ada_balasan`, atau `withdrawn` boleh membuat baru.
- AC-19 (BR-08): _Given_ pengajuan belum disetujui Kaprog, _When_ siswa atau pihak lain membuka data perusahaan, _Then_ kontak CP disamarkan pada data yang diterima klien.
- AC-82 (BR-101): _Given_ siswa mengirim usulan perusahaan baru, _When_ disimpan, _Then_ usulan tercatat `menunggu` dan tidak langsung dapat dipakai; nama yang sudah terdaftar ditolak.
- AC-83 (BR-102): _Given_ usulan perusahaan menunggu, _When_ Hubin menyetujui, _Then_ Perusahaan dan Periode PKL tahun berjalan dibuat/diaktifkan dan usulan menjadi `divalidasi`; menolak tanpa catatan minimal 10 karakter ditolak.
- AC-20 (BR-04): _Given_ Kaprog atau Walas menolak dengan catatan kurang dari 10 karakter, _When_ disimpan, _Then_ ditolak; catatan penolakan sebelumnya tetap terbaca setelah revisi.
- AC-22 (BR-02): _Given_ perusahaan sudah memiliki 6 siswa `sedang_pkl`, _When_ Kaprog menerima siswa ke-7, _Then_ peringatan kuota tampil; tanpa alasan penerimaan ditolak, dengan alasan berhasil dan alasan tercatat di audit.
- AC-23 (BR-06): _Given_ nilai akhir siswa sudah dirilis, _When_ Kaprog menandai mundur, _Then_ ditolak.
- AC-24 (BR-06): _Given_ Kaprog menandai siswa mundur dengan alasan, _Then_ status `withdrawn`, kuota terhitung ulang, bimbingan diarsipkan, penugasan guru berakhir, dan pengajuan ulang berupa record baru; tanpa alasan ditolak.
- AC-70 (BR-94): _Given_ pengajuan `surat_pengantar_terbit` yang belum ditandai diserahkan, _When_ siswa mengunggah surat balasan, _Then_ ditolak dengan petunjuk menandai surat diserahkan lebih dulu.
- AC-78 (BR-94): _Given_ pengajuan `menunggu_balasan_perusahaan` tanpa surat balasan terunggah, _When_ Kaprog menerima, _Then_ ditolak dengan petunjuk menunggu balasan.

### 6.4 Persuratan dan Dokumen

**Alur.** Sistem membentuk kelompok surat pengantar (maksimal 6 siswa per perusahaan) dari siswa yang lolos gate Walas. Hubin menerbitkan surat pengantar per kelompok dari template tetap, dengan nomor dan QR. Siswa mengunduh dokumennya dari halaman Dokumen Saya.

**Aturan**

- BR-14: Surat pengantar per kelompok, maksimal 6 siswa. Isinya: nomor, tanggal, perihal, perusahaan tujuan (nama dan alamat), tabel siswa (nama, NIS, kompetensi keahlian, alamat dan nomor HP siswa), rencana pelaksanaan sesuai periode, dan tanda tangan Kepsek (nama, NIP). Surat yang sudah terbit tidak diubah. Siswa susulan membentuk kelompok baru dengan surat baru bernomor baru. Hubin dapat membatalkan surat dan menerbitkan penggantinya bernomor baru dengan alasan tercatat; surat lama menjadi "digantikan".
- BR-15: Nomor surat memakai format per jenis surat yang disimpan di Pengaturan (BR-80) dan mengikuti format dokumen fisik sekolah. Reset per tahun ajaran.
- BR-16: Template surat (kop, redaksi) bersifat tetap dan tidak diedit lewat aplikasi; perubahan template dilakukan lewat pembaruan aplikasi.
- BR-17: Surat memuat scan TTD Kepsek yang diunggah Hubin sebagai pengaturan. Bila belum ada, penerbitan surat apa pun ditolak dengan pesan yang mengarahkan ke pengunggahan scan.
- BR-19: Setiap surat memiliki QR ke halaman verifikasi publik yang hanya menampilkan nomor, status (berlaku, digantikan, dicabut), dan tanggal terbit.
- BR-100: Dokumen yang sah dengan TTD digital + QR (definisi di BR-27): surat pengantar, surat tugas pembimbing, surat tugas visitasi, lembar pengesahan, surat keterangan PKL. Tetap fisik: surat balasan asli perusahaan. Ini default praktis, bukan putusan hukum.
- BR-78: Setelah nilai akhir siswa dirilis dan memenuhi ambang lulus, Hubin menerbitkan surat keterangan PKL (nomor, QR, template tetap). Siswa mengunduhnya dari Dokumen Saya. Bila Skema tidak memiliki ambang, surat dapat diterbitkan untuk semua siswa yang nilainya dirilis.
- BR-79: Halaman Dokumen Saya (siswa) memuat surat pengantar, lembar pengesahan, dan surat keterangan PKL milik siswa itu, dengan tombol unduh. PDF tersedia segera setelah surat terbit.

**Acceptance Criteria**

- AC-16 (BR-17): _Given_ scan TTD Kepsek belum diunggah, _When_ surat akan terbit, _Then_ penerbitan ditolak dan tidak ada nomor terpakai; setelah scan diunggah, penerbitan berhasil.
- AC-17 (BR-19): _Given_ QR surat tidak valid, _When_ dibuka di halaman verifikasi, _Then_ tampil pesan netral tanpa data.
- AC-21 (BR-14): _Given_ siswa susulan masuk setelah surat pengantar terbit, _When_ Hubin menerbitkan surat, _Then_ terbit surat baru bernomor baru untuk kelompok baru dan surat lama tidak berubah.
- AC-57 (BR-78): _Given_ nilai akhir dirilis dan memenuhi ambang, _When_ Hubin menerbitkan surat keterangan, _Then_ surat bernomor dan ber-QR muncul di Dokumen Saya siswa; _Given_ nilai belum dirilis, _Then_ penerbitan ditolak.
- AC-73 (BR-14): _Given_ kelompok perusahaan berisi 7 siswa lolos gate, _When_ surat diterbitkan, _Then_ siswa dibagi ke lebih dari satu kelompok sehingga tiap surat maksimal 6 siswa.

### 6.5 Plotting Guru dan Surat Tugas

**Alur.** Kaprog memilih siswa `sedang_pkl` (massal per perusahaan) dan menetapkan guru. Untuk siswa susulan sistem mengusulkan guru yang sudah membimbing jurusan sama di perusahaan itu. Surat tugas terbit otomatis per guru per perusahaan.

**Aturan**

- BR-10: Plotting guru dilakukan per siswa `sedang_pkl`. Satu guru boleh membimbing siswa di banyak perusahaan; satu perusahaan boleh punya lebih dari satu guru.
- BR-11: Siswa susulan diusulkan ke guru yang sudah membimbing siswa jurusan sama di perusahaan itu; Kaprog menerima atau memilih guru lain. Indikator beban guru ditampilkan.
- BR-12: Surat Tugas Pembimbing: satu surat per guru per perusahaan per periode, memuat seluruh siswa yang dibimbing guru itu di perusahaan tersebut. Jumlah siswa dibatasi kuota perusahaan (default 6), bukan batas per guru; satu guru boleh membimbing beberapa perusahaan. Setiap perubahan daftar siswa (tambah, cabut, atau ganti guru) membatalkan surat lama ("digantikan") dan menerbitkan surat baru bernomor baru berisi daftar terkini untuk guru dan perusahaan yang terkena.
- BR-13: Penggantian guru dilakukan per siswa: histori bimbingan dan hitungan interaksi ikut pindah (tidak direset); surat guru lama dan guru baru diterbitkan ulang sesuai BR-12; ada jejak audit.

**Acceptance Criteria**

- AC-02 (BR-10): _Given_ guru A membimbing siswa di perusahaan X dan Y, _When_ Kaprog memplot siswa baru di Z ke guru A, _Then_ terbit surat tugas baru guru A untuk perusahaan Z tanpa mengubah surat X dan Y.
- AC-25 (BR-12, BR-13): _Given_ siswa berpindah dari guru A ke guru B, _When_ Kaprog menyimpan, _Then_ surat guru A diterbitkan ulang tanpa siswa itu, surat guru B diterbitkan dengan siswa itu, dan histori bimbingan ikut pindah.
- AC-74 (BR-12): _Given_ guru A sudah membimbing banyak siswa di perusahaan X, _When_ Kaprog memplot siswa lain ke guru A di perusahaan Y, _Then_ plotting berhasil tanpa batas jumlah per guru; kuota perusahaan tetap membatasi jumlah siswa per perusahaan.

### 6.6 Bimbingan

**Alur.** Siswa mengunggah berkas dan keterangan → guru memberi feedback → setelah 4 interaksi berbalas siswa menandai "Bagian Akhir".

**Aturan**

- BR-20: Bimbingan hanya untuk siswa `sedang_pkl`.
- BR-21: Satu interaksi = satu upload siswa yang sudah dibalas feedback guru. "Bagian Akhir" baru bisa ditandai setelah ≥ 4 interaksi.
- BR-24: Berkas bimbingan: pdf/doc/docx, maksimal 10 MB per berkas. Berkas PDF dapat dilihat langsung di aplikasi; berkas Word diunduh guru dalam bentuk aslinya.

**Acceptance Criteria**

- AC-03 (BR-20): _Given_ siswa bukan `sedang_pkl`, _When_ mengunggah bimbingan, _Then_ ditolak walau lewat permintaan langsung.
- AC-26 (BR-21): _Given_ siswa baru punya 3 interaksi berbalas, _When_ menandai Bagian Akhir, _Then_ ditolak; setelah interaksi ke-4 diizinkan.
- AC-75 (BR-24): _Given_ siswa mengunggah berkas Word, _When_ guru membuka bimbingan itu, _Then_ guru dapat mengunduh berkas aslinya; berkas PDF tampil langsung di aplikasi.

### 6.7 Pengesahan Laporan (5-TTD) dan Portal Eksternal

**Alur.** Siswa mengunggah laporan final (v1) setelah Bagian Akhir → Guru (1) → Kaprog (2) → Pembimbing Industri (3) → Kepala Industri (4) → Kepsek (5). Penanda tangan eksternal bekerja lewat satu tautan yang memuat semua laporan yang menunggunya.

**Aturan**

- BR-73: Setelah Bagian Akhir, siswa mengunggah laporan final berformat PDF (maksimal 20 MB) sebagai versi pertama; step 1 terbuka setelah unggahan. Berkas Word ditolak pada tahap ini dengan petunjuk mengekspornya ke PDF; revisi setelah reject juga PDF.
- BR-25: Urutan: Guru Pembimbing → Kaprog → Pembimbing Industri → Kepala Industri → Kepsek. Step N hanya setelah N-1 selesai.
- BR-26: Reject di step mana pun wajib catatan ≥ 10 karakter; siswa mengunggah revisi; proses kembali langsung ke step yang menolak, step sebelumnya tetap sah.
- BR-27: "TTD digital" = aksi approval yang tercatat + QR yang dapat diverifikasi, terikat pada versi file yang disahkan. Setelah reject dan revisi, langkah yang sudah sah tetap terikat pada versi yang ditandatanganinya. Lembar pengesahan dan halaman verifikasi menampilkan versi yang ditandatangani tiap penanda tangan; QR menunjuk versi final (yang disahkan Kepsek).
- BR-28: Satu orang tidak boleh menandatangani dua step berbeda untuk siswa yang sama, kecuali pengecualian Hubin dengan alasan tercatat.
- BR-29: Jalur fallback step eksternal: Hubin mengunggah bukti TTD basah atas nama signer dengan alasan wajib dan masuk audit.
- BR-30: Bulk approve Kaprog/Kepsek memproses tiap laporan secara independen.
- BR-31: Tidak ada rollback atau reset rantai TTD.
- BR-72: TTD massal dan setiap TTD digital internal didahului ringkasan (jumlah dan daftar laporan) dan konfirmasi ulang password pengguna sebelum dieksekusi.
- BR-70: Penanda tangan eksternal menerima satu tautan per orang yang memuat seluruh laporan yang menunggu tanda tangannya, dengan pratinjau berkas dan versi, persetujuan satuan atau massal, dan penolakan dengan catatan wajib.
- BR-49: Penguji, Pembimbing, dan Kepala Industri bertindak lewat tautan yang dapat dicabut dan diterbitkan ulang oleh Kaprog/Guru/Hubin (override Hubin wajib alasan). Hanya satu tautan aktif per target. Ketiganya memakai mekanisme yang sama: tautan dikirim ke email, lalu OTP email saat membuka. Masa berlaku: tautan 7 hari, OTP 5 menit maksimal 3 percobaan, sesi 24 jam.
- BR-51: Tautan dikirim dari domain sekolah; Kaprog/Guru/Hubin dapat menyalin tautan manual (termasuk lewat `wa.me`).

**Acceptance Criteria**

- AC-55 (BR-73): _Given_ siswa belum menandai Bagian Akhir, _When_ mengunggah laporan final, _Then_ ditolak; setelah ditandai dan diunggah, step 1 terbuka.
- AC-68 (BR-73): _Given_ siswa sudah menandai Bagian Akhir, _When_ mengunggah laporan final berformat Word, _Then_ ditolak dengan petunjuk mengekspor ke PDF; unggahan PDF diterima dan step 1 terbuka.
- AC-04 (BR-26): _Given_ reject di step 3, _When_ siswa mengunggah revisi, _Then_ proses kembali ke step 3 dan step 1-2 tetap sah.
- AC-05 (BR-28): _Given_ satu orang memegang peran Walas dan Kaprog, _When_ ia menandatangani Gate 1 dan Gate 2 siswa yang sama, _Then_ aksi kedua ditolak kecuali ada pengecualian Hubin.
- AC-29 (BR-25, BR-30): _Given_ bulk TTD atas 10 laporan dengan 2 laporan belum memenuhi syarat urutan, _When_ diproses, _Then_ 8 berhasil dan 2 dilaporkan gagal beserta alasannya tanpa membatalkan yang lain.
- AC-54 (BR-72): _Given_ Kepsek memilih 12 laporan untuk TTD massal, _When_ menekan tombol tanda tangan, _Then_ tampil ringkasan "12 laporan" dan permintaan password; tanpa konfirmasi tidak ada laporan yang ditandatangani.
- AC-30 (BR-27): _Given_ reject di step 3 lalu revisi v2 dan semua step selesai, _When_ lembar pengesahan atau halaman verifikasi dibuka, _Then_ tampil v1 untuk penanda tangan step 1-2 dan v2 untuk step 3-5, dan QR menunjuk v2.
- AC-31 (BR-29): _Given_ pembimbing industri tidak merespons, _When_ Hubin mengunggah bukti TTD basah, _Then_ alasan dan bukti wajib, step ditandai sah atas nama signer, dan tercatat di audit.
- AC-52 (BR-70): _Given_ satu pembimbing industri punya 6 laporan yang menunggu, _When_ tautan diterbitkan, _Then_ ia menerima satu tautan dan satu OTP yang menampilkan keenam laporan.
- AC-27 (BR-49): _Given_ tautan aktif, _When_ Kaprog atau Hubin menerbitkan ulang, _Then_ tautan lama tidak dapat dipakai dan hanya ada satu tautan aktif untuk target itu.
- AC-28 (BR-49): _Given_ OTP salah tiga kali, _Then_ tautan tidak valid dan Kaprog dapat menerbitkan ulang.

### 6.8 Formulir Penilaian dan Skema Penilaian

**Alur.** Formulir RPL dan DKV (mengikuti formulir sekolah) tersedia sejak awal. Kaprog menyesuaikan formulir per jurusan + periode, lalu menyusun Skema Penilaian yang menunjuk formulir sebagai komponen nilai akhir.

**Aturan**

- BR-44: Kaprog mengelola Formulir Penilaian per jurusan + periode dengan penilai: pembimbing industri atau penguji. Struktur: Bagian → Butir. Bagian boleh berupa teks penjelas saja (mis. "UMUM" pada formulir DKV); butir bernilai dapat memuat deskripsi panjang (mis. teks capaian pembelajaran). Kaprog mengubah judul, label, deskripsi, urutan, dan tiga opsi (Alokasi Waktu, Kehadiran, Catatan). Formulir dapat diduplikasi ke jurusan atau periode lain. Formulir terkunci setelah ada penilaian yang terisi; perbaikan lewat duplikat.
- BR-96: Bila opsi Alokasi Waktu aktif, tiap butir bernilai memiliki isian Alokasi Waktu (angka, opsional) di samping Nilai. Isian ini informatif: tampil di layar dan cetakan, tidak masuk hitungan nilai. Makna dan satuannya belum dikonfirmasi sekolah.
- BR-97: Bila opsi Kehadiran aktif, penilai industri mengisi jumlah sakit, izin, dan tanpa keterangan per siswa; bila opsi Catatan aktif, penilai mengisi catatan per siswa. Keduanya informatif dan tidak masuk hitungan nilai. Formulir RPL mengaktifkan keduanya; formulir DKV tidak.
- BR-45: Nilai butir berskala 0-100 dan wajib terisi saat submit. Nilai per komponen = rata-rata butir bernilai. Nilai akhir = jumlah (nilai komponen × bobot) ÷ 100, berskala 0-100 dan ditampilkan dua desimal. Ambang lulus opsional, dalam skala 0-100.
- BR-46: Skema Penilaian dikonfigurasi Kaprog per jurusan + periode: komponen (sumber: sidang atau penilaian industri, masing-masing menunjuk satu formulir), bobot (total wajib 100%), ambang lulus opsional. Siklus draft → published; terkunci setelah ada nilai akhir difinalkan; perbaikan lewat duplikat. Bobot diisi Kaprog sesuai kebijakan jurusan.
- BR-98: Hubin, Kaprog, dan guru terkait dapat mencetak Formulir Penilaian dalam format sekolah (PDF, berkop sekolah) untuk satu siswa, terisi identitas siswa (nama, NIS, NISN, kelas, nomor absen), tempat dan waktu prakerin beserta lama, pimpinan industri, pembimbing sekolah dan NIP, serta nilai yang sudah masuk. NIK pimpinan industri berupa garis isian manual.

**Acceptance Criteria**

- AC-32 (BR-44): _Given_ formulir sudah punya penilaian terisi, _When_ Kaprog mengubah strukturnya, _Then_ ditolak; Kaprog dapat menduplikasinya dan mengubah salinan.
- AC-33 (BR-46): _Given_ total bobot komponen tidak 100%, _When_ Kaprog mempublikasikan Skema, _Then_ ditolak.
- AC-76 (BR-96): _Given_ formulir mengaktifkan Alokasi Waktu dan penilai mengisinya, _When_ nilai komponen dihitung, _Then_ Alokasi Waktu tidak mempengaruhi hasil; _Given_ formulir tidak mengaktifkannya, _Then_ kolom itu tidak tampil.
- AC-77 (BR-97): _Given_ formulir DKV, _When_ pembimbing industri membukanya, _Then_ tidak ada isian kehadiran dan catatan; _Given_ formulir RPL, _Then_ keduanya tampil.
- AC-79 (BR-98): _Given_ siswa dengan nilai masuk, _When_ formulir dicetak, _Then_ identitas dan nilai terisi, nama jurusan sesuai nama resmi sekolah, dan NIK berupa garis kosong.

### 6.9 Sidang

**Alur.** Kaprog melihat Pool Siap Sidang dengan ceklis kesiapan, menjadwalkan sidang, dan menetapkan penguji. Penguji membuka tautan, melihat sidang yang ditugaskan kepadanya, membuka laporan siswa, mengisi nilai, lalu menyelesaikan. Kaprog dapat mencetak daftar hadir dan berita acara.

**Aturan**

- BR-34: Siswa belum legit tidak dapat dijadwalkan. Sidang tidak dapat dijadwalkan sebelum Skema Penilaian jurusan itu dipublikasikan. Pool Siap Sidang menampilkan ceklis kesiapan per siswa (laporan legit, Skema dipublikasikan, penguji ditetapkan, penilaian industri sudah masuk); hanya dua syarat pertama yang menghalangi penjadwalan, sisanya berupa penanda.
- BR-35: Satu penguji eksternal per siswa dengan satu formulir. Durasi slot tetap (diatur di Pengaturan), ruang berupa teks bebas. Penguji hanya dapat membuka sidang yang ditugaskan kepadanya, beserta laporan siswa dalam mode baca.
- BR-36: Siswa tidak hadir: Kaprog menjadwalkan ulang, jadwal lama diarsipkan.
- BR-37: Nilai terkunci setelah disubmit. Untuk revisi, Kaprog membuka kunci nilai itu dengan alasan wajib dan menerbitkan ulang tautan penguji; nilai lama tetap berlaku sampai penguji submit ulang. Bila Kaprog menutup kembali, nilai lama berlaku.
- BR-38: Nilai di bawah ambang lulus: Kaprog menetapkan sidang ulang sebagai jadwal baru; nilai lama diarsipkan, nilai terbaru berlaku.
- BR-76: Kaprog dapat mencetak daftar hadir dan berita acara sidang per jadwal, memuat identitas siswa, penguji, waktu, dan ruang.
- BR-77: Jadwal sidang tampil sebagai daftar yang dikelompokkan per tanggal dan dapat digeser per jadwal (tanggal, waktu, ruang). Sistem memperingatkan bila penguji atau ruang bentrok pada waktu yang sama; Kaprog boleh melanjutkan.

**Acceptance Criteria**

- AC-06 (BR-34): _Given_ Skema Penilaian jurusan belum dipublikasikan, _When_ Kaprog menjadwalkan sidang, _Then_ ditolak dengan alasan jelas.
- AC-56 (BR-34): _Given_ siswa legit dengan penguji belum ditetapkan, _When_ Kaprog membuka Pool Siap Sidang, _Then_ ceklis menandai "penguji belum ditetapkan" dan penjadwalan tetap dapat dilanjutkan setelah penguji dipilih.
- AC-35 (BR-38): _Given_ nilai sidang di bawah ambang dan Kaprog menetapkan sidang ulang, _When_ nilai baru difinalkan, _Then_ nilai lama diarsipkan dan nilai terbaru berlaku.
- AC-07 (BR-37): _Given_ nilai sudah disubmit, _When_ penguji mengubahnya tanpa kunci dibuka Kaprog, _Then_ ditolak.
- AC-36 (BR-37): _Given_ Kaprog membuka kunci nilai dan menerbitkan ulang tautan, _When_ penguji submit ulang, _Then_ nilai baru berlaku dan terkunci; sebelum submit ulang nilai lama tetap berlaku.
- AC-80 (BR-77): _Given_ penguji yang sama dijadwalkan pada dua sidang berwaktu sama, _When_ Kaprog menyimpan, _Then_ peringatan bentrok tampil dan Kaprog dapat melanjutkan.

### 6.10 Penilaian Industri

**Aturan**

- BR-40: Satu tautan per perusahaan + jurusan (satu formulir), isinya matriks siswa × butir; nilai tetap per siswa. Isian Kehadiran dan Catatan per siswa mengikuti opsi formulir (BR-97).
- BR-41: Tautan dibuat oleh guru pembimbing mana pun di grup itu atau Kaprog, mencakup semua siswa aktif perusahaan+jurusan tersebut apa pun gurunya.
- BR-42: Tautan tersedia mulai H-1 bulan sebelum tanggal selesai PKL terakhir di grup itu; sebelum itu tombol nonaktif dengan tanggal mulai.
- BR-43: Siswa mundur tidak ikut. Penilaian industri terkunci per siswa saat disubmit dan tanpa revisi. Siswa yang masuk setelah pembimbing industri submit ditangani lewat penerbitan ulang tautan yang hanya membuka siswa yang belum dinilai.

**Acceptance Criteria**

- AC-08 (BR-40): _Given_ perusahaan dengan siswa dari dua guru, _When_ tautan dibuat, _Then_ pembimbing industri menerima satu tautan berisi seluruh siswa aktif jurusan itu.
- AC-37 (BR-43): _Given_ pembimbing industri sudah submit nilai siswa A-C, _When_ siswa D ditambahkan dan tautan diterbitkan ulang, _Then_ hanya D yang dapat diisi dan nilai A-C tetap terkunci.

### 6.11 Nilai Akhir

**Aturan**

- BR-47: Kaprog memfinalkan nilai akhir (hasil hitung dari Skema), lalu merilisnya lewat aksi terpisah, per siswa atau massal per jurusan + periode. Finalisasi ditahan bila ada komponen Skema yang belum tersedia untuk siswa itu, dengan pesan komponen yang kurang. Siswa hanya melihat nilai yang sudah dirilis; sebelum itu tampil "belum dirilis". Finalisasi ulang (mis. setelah sidang ulang) menggantikan nilai berlaku dan harus dirilis ulang. Siswa dianggap selesai bila nilai akhir terkininya sudah dirilis; "selesai" bukan status pengajuan.

**Acceptance Criteria**

- AC-38 (BR-47): _Given_ Skema memuat komponen yang belum tersedia untuk siswa, _When_ Kaprog memfinalkan, _Then_ ditahan dengan pesan komponen yang kurang.
- AC-39 (BR-45): _Given_ komponen bernilai 80 dan 90 dengan bobot 50% dan 50%, _When_ nilai difinalkan, _Then_ nilai akhir 85,00 dan kelulusan dibandingkan dengan ambang bila ada.
- AC-46 (BR-47): _Given_ nilai akhir sudah difinalkan tetapi belum dirilis, _When_ siswa membuka halaman nilai, _Then_ tampil "belum dirilis"; _When_ Kaprog merilis (per siswa atau massal per jurusan + periode), _Then_ nilai tampil, siswa menerima notifikasi, dan penandaan mundur ditolak (AC-23).

### 6.12 Visitasi

- BR-48: Kaprog menerbitkan surat tugas visitasi (surat tugas dengan tujuan "visitasi") untuk satu guru dan satu perusahaan yang termasuk bimbingan guru itu. Surat terbit langsung tanpa persetujuan Hubin. Masa berlaku default 7 hari, tanggal selesai inklusif sampai 23:59 WIB; surat kedaluwarsa tidak dapat dipakai. Guru pemegang surat mengunggah dokumentasi berupa gambar (maks. 5 MB).
- AC-43 (BR-48): _Given_ Kaprog membuat surat visitasi ke perusahaan di luar bimbingan guru terpilih, _Then_ ditolak; surat yang kedaluwarsa tidak dapat dipakai untuk mengunggah dokumentasi.

### 6.13 Monitoring dan Pengingat

**Aturan**

- BR-22: Pengingat bersifat pasif, tanpa eskalasi otomatis. (a) Guru yang belum merespons bimbingan dalam 3 hari kerja menerima pengingat dan terlihat oleh Kaprog. (b) Penanda tangan eksternal yang belum merespons menerima pengingat pertama setelah 3 hari kerja, lalu tiap 3 hari kerja; Hubin melihat daftar "step eksternal macet" dan dapat mengirim ulang tautan dengan satu aksi; fallback BR-29 dipakai bila pengingat tidak berhasil. (c) Guru yang belum membuat tautan penilaian industri menerima pengingat harian mulai H-7 sebelum tanggal selesai PKL terakhir di grup itu. (d) Pengajuan dan laporan macet (lihat Glosarium) muncul di daftar macet Kaprog (jurusannya) dan Hubin (seluruh sekolah); Kaprog menerima pengingat harian.
- BR-83: Kaprog dan Hubin memiliki halaman detail siswa yang memuat linimasa lengkap, perusahaan, guru, laporan, nilai, dan dokumen. Walas dan Guru melihat versi baca sebatas cakupannya. Siswa melihat data dirinya.

**Acceptance Criteria**

- AC-40 (BR-22): _Given_ guru belum merespons bimbingan 3 hari kerja, _Then_ guru menerima pengingat pasif dan Kaprog melihatnya di daftar macet tanpa eskalasi otomatis.
- AC-53 (BR-22): _Given_ penanda tangan eksternal belum merespons 3 hari kerja, _Then_ ia menerima pengingat, langkah itu muncul di daftar macet Hubin, dan Hubin dapat mengirim ulang tautan.
- AC-41 (§3): _Given_ Walas membuka daftar monitoring atau mencari nama siswa dari kelas lain, _Then_ hanya siswa kelasnya yang tampil, tanpa aksi ubah data.

### 6.14 Ekspor Akreditasi dan Konten Publik

- BR-61: Ekspor akreditasi hanya oleh Hubin, format Excel dengan filter periode. Kolom default: identitas siswa, kelas, jurusan, perusahaan, periode, tanggal PKL, guru pembimbing, nomor surat, nilai akhir.
- BR-62: Landing dan FAQ publik tanpa login hanya menampilkan FAQ yang dipublikasikan. Hubin mengelola FAQ.
- BR-55: Retensi dokumen, nilai, dan audit log 5 tahun ajaran lalu dihapus atau dianonimkan; audit log hanya dapat dilihat Hubin. Banyak data siswa di bawah umur sehingga kebijakan ini wajib dikonfirmasi sekolah (termasuk UU PDP) sebelum data siswa asli masuk produksi. Sampai itu, semua data disimpan.
- AC-45 (BR-62): _Given_ FAQ tidak dipublikasikan, _When_ pengunjung membuka halaman FAQ, _Then_ FAQ itu tidak tampil.

## 7. Layar dan Perilaku

Bagian ini mendaftar kemampuan fungsional per peran. Tampilan, tata letak, dan komponen tiap halaman ada di `DESIGN.md`.

### 7.1 Publik dan akun

| Layar                               | Fungsi                                                                                                         |
| ----------------------------------- | -------------------------------------------------------------------------------------------------------------- |
| Landing                             | Pengantar, alur singkat, tombol masuk                                                                          |
| FAQ                                 | FAQ terpublikasi, pencarian, 7-10 item per halaman                                                             |
| Verifikasi dokumen                  | Nomor, status, tanggal terbit; versi per penanda tangan untuk lembar pengesahan; pesan netral bila tidak valid |
| Login, atur password, lupa password | Galat seragam; aturan password ditampilkan                                                                     |
| Profil                              | Data diri, ganti password, keluar dari semua perangkat                                                         |
| Halaman galat                       | Pesan dan jalan kembali                                                                                        |

### 7.2 Siswa

| Layar        | Fungsi                                                                                                                                                                                                                                                                                                |
| ------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Beranda      | Langkah siswa sekarang dan aksi berikutnya, posisi dalam alur, pemberitahuan penting, guru dan perusahaan setelah ditetapkan, FAQ pilihan, kontak Hubin; tanpa pengajuan aktif hanya "Mulai pengajuan PKL"                                                                                            |
| Pengajuan    | Buat (pencarian perusahaan + isian otomatis, peringatan nama mirip), atau usulan perusahaan baru (nama, alamat, telepon, email, kontak CP) dengan daftar status usulan; detail dengan linimasa dan riwayat tindakan, catatan penolakan, tandai surat sudah diserahkan, unggah surat balasan, batalkan |
| Dokumen Saya | Surat pengantar, lembar pengesahan, surat keterangan PKL; unduh                                                                                                                                                                                                                                       |
| Bimbingan    | Unggah berkas + keterangan, feedback, penghitung interaksi, tandai Bagian Akhir setelah 4 interaksi                                                                                                                                                                                                   |
| Laporan      | Unggah laporan final (PDF), posisi 5-TTD, catatan reject, unggah revisi (PDF)                                                                                                                                                                                                                         |
| Sidang       | Jadwal, ruang, waktu, status kesiapan                                                                                                                                                                                                                                                                 |
| Nilai        | Nilai setelah dirilis, beserta rinciannya                                                                                                                                                                                                                                                             |

### 7.3 Wali Kelas, Guru, Kepsek

| Layar                    | Fungsi                                                                                                                                                                      |
| ------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Walas: Gate TTD          | Antrean, satuan/massal, tolak dengan catatan                                                                                                                                |
| Walas: Monitoring        | Daftar siswa kelas sendiri, baca saja, filter tahap (Draft & Verifikasi, Menunggu TTD Walas, Surat & Balasan, Sedang PKL, Selesai, Tidak berlanjut), detail siswa baca saja |
| Guru: Bimbingan          | Daftar siswa, lihat PDF atau unduh berkas asli, feedback, ACC Laporan Final                                                                                                 |
| Guru: Surat Tugas        | Surat tugas pembimbing dan visitasi milik guru; unggah dokumentasi visitasi                                                                                                 |
| Guru: Penilaian Industri | Per perusahaan + jurusan, buat/terbit ulang tautan, aktif hanya di jendelanya, cetak formulir                                                                               |
| Kepsek: TTD              | Daftar, pratinjau, TTD satuan/massal dengan ringkasan dan konfirmasi password, hasil per laporan (berhasil dan gagal beserta alasan), riwayat                               |

### 7.4 Kaprog

| Layar                                          | Fungsi                                                                                                                                                                                                                                                 |
| ---------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Pengajuan                                      | Satu tabel pengajuan jurusan (nama, NIS, kelas, perusahaan, status) dengan aksi Detail, Setujui/Tolak, Terima, dan Tandai mundur sesuai status; indikator kuota dan peringatan; terima dengan override beralasan; `tidak_ada_balasan` manual           |
| Plotting                                       | Satu halaman: tabel perusahaan (jumlah siswa jurusan, guru pembimbing) dan daftar beban guru; usulan guru untuk susulan; tidak ada batas per guru, kuota perusahaan (default 6) membatasi                                                              |
| Surat Tugas                                    | Daftar surat tugas pembimbing, terbitkan surat tugas visitasi                                                                                                                                                                                          |
| Laporan                                        | Satu tabel laporan jurusan: siswa, perusahaan, status (peran + status), dan aksi. Hanya baris di langkah 2 yang punya aksi Detail, Revisi, dan Verifikasi; baris lain tanpa aksi                                                                       |
| Sidang `[tab: Siswa \| Jadwal]`                | Tab Siswa: tabel siswa dengan nilai, status, dan aksi sesuai status (jadwalkan, geser, tidak hadir, sidang ulang, finalkan, rilis, buka kunci, cetak). Tab Jadwal: tabel sesi (hari/sesi, tanggal, jumlah siswa, penguji) dengan detail sesi berurutan |
| Penilaian `[tab: Formulir \| Skema Penilaian]` | Konfigurasi formulir (bagian, butir, opsi, duplikat), Skema: komponen, bobot, ambang, publish                                                                                                                                                          |
| Detail siswa                                   | Pusat informasi satu siswa, termasuk cetak formulir penilaian                                                                                                                                                                                          |

### 7.5 Hubin

| Layar                                                                               | Fungsi                                                                                                                                                  |
| ----------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Dashboard                                                                           | Metrik M3 dan M6, daftar macet, dan tugas yang menunggu                                                                                                 |
| Master Data `[tab: Perusahaan \| Signer Industri \| Penguji \| Akademik \| Usulan]` | Resolver duplikat, merge, impor, verifikasi signer; data penguji; jurusan, kelas, penugasan Walas/Kaprog/guru; tinjau usulan perusahaan (setujui/tolak) |
| Akun `[tab: Siswa \| Guru & Staf]`                                                  | CRUD, kirim ulang tautan atur password, impor                                                                                                           |
| Tahun Ajaran                                                                        | Impor ulang siswa (upsert NIS), nonaktifkan akun, kunci periode (satu Tahun Ajaran = satu periode PKL)                                                  |
| Detail siswa                                                                        | Pusat informasi satu siswa lintas jurusan, termasuk cetak formulir penilaian                                                                            |
| Persuratan `[tab: Surat Pengantar \| Surat Keterangan]`                             | Penerbitan, pembatalan dan penerbitan ulang                                                                                                             |
| Tindak Lanjut `[tab: Step Eksternal Macet \| Fallback TTD \| Link Eksternal]`       | Kirim ulang, bukti TTD basah beralasan, cabut/terbit ulang beralasan                                                                                    |
| FAQ                                                                                 | CRUD                                                                                                                                                    |
| Laporan `[tab: Ekspor Akreditasi \| Audit Log]`                                     | Ekspor Excel; audit hanya Hubin                                                                                                                         |
| Pengaturan                                                                          | Nilai konfigurasi (BR-80) dan scan TTD Kepsek (BR-17)                                                                                                   |

### 7.6 Portal eksternal (tanpa menu internal)

| Layar                  | Fungsi                                                                                                     |
| ---------------------- | ---------------------------------------------------------------------------------------------------------- |
| Verifikasi             | OTP email                                                                                                  |
| Penguji: daftar sidang | Sidang yang ditugaskan dengan penanda sudah/belum dinilai                                                  |
| Penguji: form nilai    | Profil singkat dan laporan siswa (baca saja), isi nilai, "Simpan & Selesaikan", lanjut ke siswa berikutnya |
| Penanda tangan         | Semua laporan menunggu, pratinjau PDF dan versi, setuju/tolak (catatan wajib), satuan/massal               |
| Penilaian industri     | Matriks siswa × butir (plus kehadiran dan catatan bila aktif), hanya siswa yang belum dinilai              |
| Tautan tidak valid     | Pesan netral + permintaan tautan baru                                                                      |
| Selesai                | Penutup; sesi berakhir                                                                                     |

## 8. Notifikasi

**Kanal**: A = in-app (wajib), E = email (wajib bila ditandai). Email dikirim dari domain sekolah. Tautan eksternal selalu lewat E dan dapat disalin manual (BR-51).

| Kejadian                                                         | Penerima                              | Kanal                              | Waktu              |
| ---------------------------------------------------------------- | ------------------------------------- | ---------------------------------- | ------------------ |
| Akun dibuat / tautan atur password dikirim ulang                 | Pengguna                              | E                                  | Segera             |
| Pengajuan disubmit                                               | Kaprog jurusan                        | A                                  | Segera             |
| Disetujui Kaprog                                                 | Walas kelas, siswa                    | A                                  | Segera             |
| Ditolak Kaprog/Walas (dengan catatan)                            | Siswa                                 | A + E                              | Segera             |
| Surat pengantar terbit                                           | Siswa                                 | A + E                              | Segera             |
| Surat balasan diunggah                                           | Kaprog                                | A                                  | Segera             |
| Diterima (`sedang_pkl`) / ditolak perusahaan / tidak ada balasan | Siswa                                 | A + E                              | Segera             |
| Siswa ditandai mundur                                            | Siswa                                 | A + E                              | Segera             |
| Plotting guru atau ganti guru                                    | Guru, siswa                           | A + E (guru), A (siswa)            | Segera             |
| Surat tugas terbit atau terbit ulang                             | Guru                                  | A                                  | Segera             |
| Surat tugas visitasi terbit                                      | Guru                                  | A + E                              | Segera             |
| Bimbingan diunggah / feedback diberikan                          | Guru / siswa                          | A                                  | Segera             |
| Guru belum merespons 3 hari kerja                                | Guru (Kaprog melihat di daftar macet) | A                                  | Harian, pasif      |
| Bagian Akhir ditandai                                            | Guru                                  | A                                  | Segera             |
| Step TTD menunggu penanda tangan internal                        | Kaprog / Kepsek                       | A (+ E untuk Kepsek)               | Segera             |
| Tautan TTD 3/4 diterbitkan                                       | Pembimbing / Kepala Industri          | E                                  | Segera             |
| Pengingat penanda tangan eksternal belum merespons               | Pembimbing / Kepala Industri          | E                                  | Tiap 3 hari kerja  |
| Step eksternal macet                                             | Hubin                                 | A                                  | Segera             |
| Signer industri belum terverifikasi saat rantai tiba             | Hubin                                 | A + E                              | Segera             |
| Reject TTD (dengan catatan)                                      | Siswa, guru                           | A + E (siswa)                      | Segera             |
| Laporan legit                                                    | Siswa, Kaprog                         | A                                  | Segera             |
| Pengajuan/laporan macet > X hari kerja                           | Kaprog                                | A                                  | Harian, pasif      |
| Jadwal sidang dibuat atau berubah                                | Siswa, penguji                        | A + E (siswa), E (penguji: tautan) | Segera             |
| Nilai sidang disubmit                                            | Kaprog                                | A                                  | Segera             |
| Kunci nilai dibuka (revisi)                                      | Penguji                               | E (tautan baru)                    | Segera             |
| Jendela penilaian industri terbuka                               | Guru                                  | A                                  | Saat jendela mulai |
| Pengingat H-7 tautan penilaian industri belum dibuat             | Guru                                  | A + E                              | Harian             |
| Nilai akhir dirilis                                              | Siswa                                 | A + E                              | Saat dirilis       |
| Surat keterangan PKL terbit                                      | Siswa                                 | A                                  | Segera             |

## 9. Target Pengalaman Produk

- Perangkat minimum: Android dengan Chrome dua versi terakhir, layar 360px.
- Halaman utama terasa cepat di jaringan 4G; angka terukurnya ditetapkan di `TRD.md`.
- Tersedia selama jam kerja sekolah.
- Data tidak hilang akibat gangguan harian; target pemulihan ditetapkan di `TRD.md`.
- Beban puncak yang harus tertangani: pengajuan massal dan TTD massal oleh Kepsek.
- Seluruh teks antarmuka berbahasa Indonesia.

## 10. Daftar Fitur (seluruhnya MVP)

| ID  | Fitur                                                        |
| --- | ------------------------------------------------------------ |
| F1  | Autentikasi, atur password, ganti peran, keluar              |
| F2  | Master data, pengaturan, impor                               |
| F3  | Pengajuan, kuota, penerimaan, tandai mundur, pembatalan      |
| F4  | Plotting guru dan surat tugas                                |
| F5  | Bimbingan laporan                                            |
| F6  | Pengesahan 5-TTD, fallback TTD, portal eksternal             |
| F7  | Dokumen, nomor surat, QR, Dokumen Saya, surat keterangan PKL |
| F8  | Formulir Penilaian dan Skema Penilaian, cetak formulir       |
| F9  | Sidang, nilai, daftar hadir dan berita acara                 |
| F10 | Penilaian industri                                           |
| F11 | Notifikasi (in-app, email)                                   |
| F12 | Dashboard, monitoring, detail siswa                          |
| F13 | Impor Tahun Ajaran                                           |
| F14 | Surat tugas visitasi                                         |
| F15 | Ekspor akreditasi                                            |
| F16 | Landing dan FAQ                                              |

## 11. Perubahan dari v5

**Dihapus** (ID tidak dipakai ulang)

- Role Admin Sistem, restore dari aplikasi, layar kegagalan teknis (BR-92, AC-67, BR-93, AC-69, BR-95, AC-71).
- Pratinjau Word → PDF (BR-91, AC-65); push notification (BR-89).
- Sesi lanjutan: perangkat pribadi/umum, deteksi perangkat baru, "bukan saya", daftar sesi, paksa keluar, batas per peran (BR-65, BR-67, BR-68, AC-60, AC-66).
- Status provisional, dokumen fisik, dan pengingatnya (AC-58).
- Slot kuota empat keadaan dan reservasi (BR-03, BR-90, AC-01, AC-62 s.d. AC-64).
- Plt (BR-32, AC-42); penilaian pembimbing (BR-57, AC-61); cascade shift (BR-39, AC-34); pencarian global; kanban Walas; metrik M1, M2, M4, M5.
- Template surat yang dapat diedit dan surat tertahan (BR-17 diganti); addendum surat; alur dua tahap visitasi dan withdrawal dua arah.
- Kenaikan kelas, arsip, dan impor historis (BR-53 diganti impor ulang upsert NIS); kategori FAQ; antrean ekspor dan retensi berkas ekspor.

**Disederhanakan**

- Surat pengantar per kelompok maksimal 6 siswa; surat tugas per guru per perusahaan memuat siswa yang dibimbing, dibatasi kuota perusahaan (default 6); perubahan = terbit ulang (BR-12, BR-13, BR-14).
- Login pertama lewat tautan atur password (BR-52); satu OTP email untuk seluruh pihak eksternal (BR-49).
- Kuota = jumlah siswa `sedang_pkl` dengan peringatan dan override (BR-02).
- Skala nilai tetap 0-100, bobot wajib 100%, ambang opsional (BR-45, BR-46).

**Ditambahkan**

- Formulir Penilaian yang dapat dikonfigurasi dengan template RPL dan DKV (BR-44), Alokasi Waktu (BR-96), Kehadiran dan Catatan (BR-97), cetak formulir (BR-98).
- Data identitas tambahan dan satu nama resmi jurusan (BR-99).
- Syarat surat balasan untuk penerimaan (BR-94, AC-78).

**Digabung** (tumpang tindih dihapus)

- BR-23 dan BR-56 → BR-06 (pembatalan dan mundur); aturan ganti guru dari BR-23 → BR-13.
- BR-58 dan BR-59 → BR-47 (finalisasi, rilis, definisi selesai).
- BR-74 → BR-34 (syarat dan ceklis sidang).
- Bagian lanjutan BR-75 (portal penguji) → BR-35.
- BR-71, BR-22, bagian macet BR-09 dan BR-87, serta pengingat H-7 BR-42 → BR-22 (pengingat dan macet).
- Bagian signer BR-50 → BR-07. Terbit ulang surat tugas hanya di BR-12; BR-13 hanya mengatur penggantian guru.
- Scan TTD Kepsek hanya di BR-17; BR-80 tidak lagi mencantumkannya. Daftar dokumen sah dipisah dari BR-27 menjadi BR-100.

**Dipindahkan ke `TRD.md`** (bukan aturan bisnis)

- BR-05 (anti-ganda), BR-33 (otorisasi per peran dan cakupan), BR-63, BR-64, BR-66, BR-69 (sesi dan keluar), bagian galat BR-50, bagian "nomor tidak duplikat" BR-15, bagian "ekspor tidak parsial" BR-61, dan batas tidak aktif sesi.
- AC-11, AC-15, AC-44, AC-47, AC-48, AC-49, AC-50, AC-51, dan bagian galat AC-28.

**Dipindahkan ke `DESIGN.md`** (perilaku UI)

- BR-82 (kotak cari), BR-84 (pusat notifikasi), BR-86 (alasan terkunci, beserta tabel halaman bersyarat), BR-87 (dashboard), serta bagian paginasi dan pesan kosong BR-62 dan AC-45.
- Cakupan hasil pencarian (bagian sistem BR-82) dan AC-59 ada di `TRD.md`.

## 12. Asumsi yang Berlaku dan Perlu Konfirmasi Sekolah

Tidak ada yang menahan pengembangan. Jawaban sekolah mengubah nilai atau teks, bukan arsitektur.

| Hal                                                   | Asumsi                                                                                                                                           | Dikonfirmasi sebelum                                       |
| ----------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------- |
| Makna Alokasi Waktu (BR-96)                           | Angka opsional dan informatif, tidak masuk hitungan nilai; satuan belum ditentukan                                                               | Sebelum formulir pertama dipakai (tanya Kaprog atau Hubin) |
| Nama resmi tiap jurusan (BR-99)                       | Mengikuti surat resmi sekolah                                                                                                                    | Go-live                                                    |
| Format nomor surat tugas dan surat keterangan (BR-15) | Format disimpan di Pengaturan; contoh surat pengantar sudah ada                                                                                  | Go-live                                                    |
| Dokumen sah dengan TTD digital + QR (BR-27)           | Surat pengantar, surat tugas, surat visitasi, lembar pengesahan, surat keterangan PKL sah digital; surat balasan perusahaan tetap fisik          | Go-live                                                    |
| Bobot, ambang, penentu dan waktu rilis nilai          | Kaprog mengisi bobot di Skema; Kaprog memfinalkan lalu merilis; skala 0-100; ambang boleh kosong                                                 | Sebelum sidang pertama                                     |
| Penilaian oleh pembimbing sekolah                     | Tidak dipakai                                                                                                                                    | Saat Skema pertama dibuat                                  |
| Nomor surat                                           | Reset per tahun ajaran                                                                                                                           | Go-live                                                    |
| Masa berlaku tautan, OTP, sesi eksternal              | 7 hari, 5 menit (maks. 3 percobaan), 24 jam                                                                                                      | Go-live                                                    |
| Batas ukuran berkas                                   | Bimbingan 10 MB, laporan final 20 MB, gambar visitasi 5 MB                                                                                       | Go-live                                                    |
| Password                                              | Minimal 10 karakter, huruf besar, kecil, angka; tautan atur password 24 jam, lupa password 30 menit (BR-52)                                      | Go-live                                                    |
| Kuota                                                 | Default 6 per perusahaan per periode; kuota terpakai = siswa `sedang_pkl`; lebih dari kuota perlu alasan                                         | Go-live                                                    |
| Berkas laporan final                                  | PDF wajib untuk pengesahan; Word hanya di bimbingan (BR-73, BR-24)                                                                               | Go-live                                                    |
| Surat tugas visitasi                                  | Terbit langsung oleh Kaprog tanpa persetujuan Hubin                                                                                              | Go-live                                                    |
| Kolom ekspor akreditasi                               | Seperti BR-61                                                                                                                                    | Sebelum fitur diuji dengan Hubin                           |
| Periode PKL (BR-53, BR-60)                            | Satu Tahun Ajaran = satu periode PKL; bila sekolah memiliki beberapa periode dalam satu tahun ajaran, struktur periode dipisah dari Tahun Ajaran | Go-live                                                    |
| Retensi dan privasi (BR-55)                           | 5 tahun ajaran; sementara semua data disimpan                                                                                                    | **Sebelum data siswa asli masuk produksi**                 |
