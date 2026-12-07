export type PklJourneyStep = {
    id: string;
    title: string;
    description: string;
    href: string;
};

/**
 * The seven PKL stages a student walks through. One source for the Beranda
 * stepper and the help dialog, so the wording never drifts.
 */
export const pklJourney: PklJourneyStep[] = [
    {
        id: 'pengajuan',
        title: 'Pengajuan',
        description:
            'Pilih perusahaan tempat PKL lalu kirim pengajuan. Kaprog dan wali kelas memverifikasinya.',
        href: '/pengajuan',
    },
    {
        id: 'surat_pengantar',
        title: 'Surat pengantar',
        description:
            'Hubin menerbitkan surat pengantar untuk perusahaan. Unduh di Dokumen Saya.',
        href: '/dokumen-saya',
    },
    {
        id: 'penerimaan',
        title: 'Penerimaan',
        description:
            'Serahkan surat ke perusahaan, lalu unggah surat balasannya. Kaprog menerima pengajuanmu.',
        href: '/pengajuan',
    },
    {
        id: 'bimbingan',
        title: 'Bimbingan',
        description:
            'Unggah draft dan progres laporan, lalu terima umpan balik dari guru pembimbing.',
        href: '/bimbingan',
    },
    {
        id: 'pengesahan',
        title: 'Pengesahan laporan',
        description:
            'Unggah laporan final. Lima pihak menandatanganinya sebelum dinyatakan sah.',
        href: '/laporan',
    },
    {
        id: 'sidang',
        title: 'Sidang',
        description: 'Sidang dijadwalkan dan dinilai oleh penguji.',
        href: '/sidang',
    },
    {
        id: 'nilai',
        title: 'Nilai',
        description: 'Nilai akhir dirilis ke rapor PKL-mu.',
        href: '/nilai',
    },
];
