<?php

/*
|--------------------------------------------------------------------------
| Role menus (DESIGN -> Navigasi)
|--------------------------------------------------------------------------
|
| One list per role, shared as the `navigation` Inertia prop. Titles come from
| the DESIGN menu table; icon names are resolved in resources/js/lib/
| navigation.ts. Paths are the Indonesian URLs their module adds; only
| /beranda exists in M1, the rest answer 404 until their milestone.
|
*/

return [
    'menus' => [
        'siswa' => [
            ['title' => 'Beranda', 'href' => '/beranda', 'icon' => 'home'],
            ['title' => 'Pengajuan', 'href' => '/pengajuan', 'icon' => 'file-text'],
            ['title' => 'Dokumen Saya', 'href' => '/dokumen-saya', 'icon' => 'folder-open'],
            ['title' => 'Bimbingan', 'href' => '/bimbingan', 'icon' => 'messages-square'],
            ['title' => 'Laporan', 'href' => '/laporan', 'icon' => 'clipboard-check'],
            ['title' => 'Sidang', 'href' => '/sidang', 'icon' => 'calendar-days'],
            ['title' => 'Nilai', 'href' => '/nilai', 'icon' => 'award'],
        ],
        'wali_kelas' => [
            ['title' => 'Dashboard', 'href' => '/beranda', 'icon' => 'layout-dashboard'],
            ['title' => 'Gate TTD', 'href' => '/gate-ttd', 'icon' => 'pen-line'],
            ['title' => 'Monitoring', 'href' => '/monitoring', 'icon' => 'users'],
        ],
        'guru_pembimbing' => [
            ['title' => 'Dashboard', 'href' => '/beranda', 'icon' => 'layout-dashboard'],
            ['title' => 'Bimbingan', 'href' => '/bimbingan', 'icon' => 'messages-square'],
            ['title' => 'Surat Tugas', 'href' => '/surat-tugas', 'icon' => 'file-check-2'],
            ['title' => 'Penilaian', 'href' => '/penilaian', 'icon' => 'award'],
        ],
        'kaprog' => [
            ['title' => 'Dashboard', 'href' => '/beranda', 'icon' => 'layout-dashboard'],
            ['title' => 'Pengajuan', 'href' => '/pengajuan', 'icon' => 'file-text'],
            ['title' => 'Plotting', 'href' => '/plotting', 'icon' => 'network'],
            ['title' => 'Surat Tugas', 'href' => '/surat-tugas', 'icon' => 'file-check-2'],
            ['title' => 'Laporan', 'href' => '/laporan', 'icon' => 'clipboard-check'],
            ['title' => 'Sidang', 'href' => '/sidang', 'icon' => 'calendar-days'],
            ['title' => 'Penilaian', 'href' => '/penilaian', 'icon' => 'award'],
        ],
        'hubin' => [
            ['title' => 'Dashboard', 'href' => '/beranda', 'icon' => 'layout-dashboard'],
            ['title' => 'Master Data', 'href' => '/master-data', 'icon' => 'building-2'],
            ['title' => 'Akun', 'href' => '/akun', 'icon' => 'users'],
            ['title' => 'Tahun Ajaran', 'href' => '/tahun-ajaran', 'icon' => 'graduation-cap'],
            ['title' => 'Persuratan', 'href' => '/persuratan', 'icon' => 'file-text'],
            ['title' => 'Tindak Lanjut', 'href' => '/tindak-lanjut', 'icon' => 'shield-check'],
            ['title' => 'FAQ', 'href' => '/kelola-faq', 'icon' => 'messages-square'],
            ['title' => 'Laporan', 'href' => '/laporan', 'icon' => 'clipboard-check'],
            ['title' => 'Pengaturan', 'href' => '/pengaturan', 'icon' => 'settings'],
        ],
        'kepala_sekolah' => [
            ['title' => 'Dashboard', 'href' => '/beranda', 'icon' => 'layout-dashboard'],
            ['title' => 'TTD', 'href' => '/ttd', 'icon' => 'pen-line'],
            ['title' => 'Riwayat', 'href' => '/riwayat', 'icon' => 'file-check-2'],
        ],
    ],

    // Four main items for the Siswa bottom bar; the rest stays in the burger menu.
    'bottom' => [
        'siswa' => ['/beranda', '/pengajuan', '/bimbingan', '/laporan'],
    ],
];
