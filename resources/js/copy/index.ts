/**
 * Baku UI copy (DESIGN -> Voice & Content Strategy). Labels live here so a
 * role menu, a badge, and a page heading never drift apart.
 */
export const copy = {
    appName: 'SIM PKL',
    schoolName: 'SMKN 1 Kota Bekasi',
    roles: {
        siswa: 'Siswa',
        wali_kelas: 'Wali Kelas',
        guru_pembimbing: 'Guru Pembimbing',
        kaprog: 'Kaprog (Kepala Program)',
        hubin: 'Hubin',
        kepala_sekolah: 'Kepala Sekolah',
    },
    nav: {
        beranda: 'Beranda',
        dashboard: 'Dashboard',
        pengajuan: 'Pengajuan',
        dokumenSaya: 'Dokumen Saya',
        bimbingan: 'Bimbingan',
        laporan: 'Laporan',
        sidang: 'Sidang',
        nilai: 'Nilai',
        gateTtd: 'Gate TTD',
        monitoring: 'Monitoring',
        suratTugas: 'Surat Tugas',
        penilaian: 'Penilaian',
        plotting: 'Plotting',
        masterData: 'Master Data',
        akun: 'Akun',
        tahunAjaran: 'Tahun Ajaran',
        persuratan: 'Persuratan',
        tindakLanjut: 'Tindak Lanjut',
        faq: 'FAQ',
        pengaturan: 'Pengaturan',
        ttd: 'TTD',
        riwayat: 'Riwayat',
    },
    actions: {
        masuk: 'Masuk',
        keluar: 'Keluar',
        profil: 'Profil',
        selesai: 'Selesai',
        bukaMenu: 'Buka menu',
        notifikasi: 'Notifikasi',
        gantiPeran: 'Ganti peran',
        pilihPeran: 'Pilih peran aktif',
        tandaiSemuaDibaca: 'Tandai semua dibaca',
        cari: 'Cari',
        bersihkan: 'Bersihkan',
        batal: 'Batal',
    },
    shell: {
        activeRole: 'Peran aktif',
        menu: 'Menu utama',
        skipToContent: 'Lewati ke konten',
        footerContact: 'Hubungi Hubin SMKN 1 Kota Bekasi untuk bantuan.',
    },
    empty: {
        dashboardTitle: 'Belum ada tugas',
        dashboardDescription:
            'Tugas yang menunggu akan muncul di sini setelah fitur modulnya tersedia.',
    },
    notifications: {
        title: 'Notifikasi',
        description: 'Pemberitahuan terbaru untuk peran aktif kamu.',
        unread: 'belum dibaca',
        emptyTitle: 'Belum ada notifikasi',
        emptyDescription:
            'Pemberitahuan akan muncul di sini saat ada perubahan pada data kamu.',
        viewAll: 'Lihat semua notifikasi',
        older: 'Sebelumnya',
        newer: 'Berikutnya',
    },
    session: {
        title: 'Sesi akan berakhir',
        description:
            'Sesi kamu berakhir dalam 60 detik karena tidak ada aktivitas. Pilih perpanjang untuk tetap masuk.',
        extend: 'Perpanjang sesi',
    },
    penerimaan: {
        title: 'Penerimaan',
        description: 'Terima atau tutup pengajuan setelah perusahaan membalas.',
        accept: 'Terima',
        reject: 'Tolak perusahaan',
        noReply: 'Tandai tidak ada balasan',
        withdraw: 'Tandai mundur',
        replyMissing: 'Tombol aktif setelah surat balasan diunggah.',
        overrideTitle: 'Kuota penuh, isi alasan',
        withdrawTitle: 'Tandai siswa mundur',
    },
    plotting: {
        title: 'Plotting',
        description:
            'Tetapkan guru pembimbing per perusahaan dan pantau beban guru.',
        need: 'Perlu plotting',
        workload: 'Beban guru',
        assign: 'Plot ke guru',
        replace: 'Ganti guru',
        capHint: 'Maksimal 10 siswa per guru per perusahaan.',
    },
    visitasi: {
        title: 'Visitasi',
        description: 'Surat tugas visitasi dan dokumentasinya.',
        issue: 'Terbitkan surat visitasi',
        upload: 'Unggah dokumentasi',
        expired:
            'Surat visitasi kedaluwarsa. Minta Kaprog menerbitkan surat baru.',
    },
    bagianAkhir: {
        mark: 'Tandai Bagian Akhir',
        locked: 'Bagian Akhir aktif setelah 4 interaksi berbalas.',
        reminder:
            'Bagian Akhir sudah ditandai. Unggah laporan final di menu Laporan.',
    },
    bimbingan: {
        title: 'Bimbingan',
        description: 'Riwayat bimbingan dan umpan balik guru pembimbing.',
        upload: 'Unggah bimbingan',
        feedback: 'Kirim umpan balik',
    },
} as const;

export type Copy = typeof copy;
