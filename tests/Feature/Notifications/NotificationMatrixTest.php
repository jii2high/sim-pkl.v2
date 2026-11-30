<?php

use App\Enums\NotificationAudience;

/**
 * PRD section 8 (A8) transcribed row by row, in the order the table lists it.
 * Recipients are stored as the audience labels the enum exposes so the test
 * compares meaning, not config keys.
 *
 * @return array<string, array{label: string, audiences: array<string, list<string>>, timing: string}>
 */
function prdNotificationMatrix(): array
{
    return [
        'account.created' => [
            'label' => 'Akun dibuat / tautan atur password dikirim ulang',
            'audiences' => ['Pengguna' => ['E']],
            'timing' => 'Segera',
        ],
        'application.submitted' => [
            'label' => 'Pengajuan disubmit',
            'audiences' => ['Kaprog jurusan' => ['A']],
            'timing' => 'Segera',
        ],
        'application.major_head_approved' => [
            'label' => 'Disetujui Kaprog',
            'audiences' => ['Walas kelas' => ['A'], 'Siswa' => ['A']],
            'timing' => 'Segera',
        ],
        'application.rejected' => [
            'label' => 'Ditolak Kaprog/Walas (dengan catatan)',
            'audiences' => ['Siswa' => ['A', 'E']],
            'timing' => 'Segera',
        ],
        'letter.cover_issued' => [
            'label' => 'Surat pengantar terbit',
            'audiences' => ['Siswa' => ['A', 'E']],
            'timing' => 'Segera',
        ],
        'letter.reply_uploaded' => [
            'label' => 'Surat balasan diunggah',
            'audiences' => ['Kaprog jurusan' => ['A']],
            'timing' => 'Segera',
        ],
        'application.company_response' => [
            'label' => 'Diterima (sedang_pkl) / ditolak perusahaan / tidak ada balasan',
            'audiences' => ['Siswa' => ['A', 'E']],
            'timing' => 'Segera',
        ],
        'student.withdrawn' => [
            'label' => 'Siswa ditandai mundur',
            'audiences' => ['Siswa' => ['A', 'E']],
            'timing' => 'Segera',
        ],
        'supervision.assigned' => [
            'label' => 'Plotting guru atau ganti guru',
            'audiences' => ['Guru' => ['A', 'E'], 'Siswa' => ['A']],
            'timing' => 'Segera',
        ],
        'letter.assignment_issued' => [
            'label' => 'Surat tugas terbit atau terbit ulang',
            'audiences' => ['Guru' => ['A']],
            'timing' => 'Segera',
        ],
        'letter.visit_assignment_issued' => [
            'label' => 'Surat tugas visitasi terbit',
            'audiences' => ['Guru' => ['A', 'E']],
            'timing' => 'Segera',
        ],
        'guidance.uploaded' => [
            'label' => 'Bimbingan diunggah / feedback diberikan',
            'audiences' => ['Guru' => ['A'], 'Siswa' => ['A']],
            'timing' => 'Segera',
        ],
        'guidance.teacher_inactive' => [
            'label' => 'Guru belum merespons 3 hari kerja',
            'audiences' => ['Guru' => ['A']],
            'timing' => 'Harian, pasif',
        ],
        'guidance.final_section_marked' => [
            'label' => 'Bagian Akhir ditandai',
            'audiences' => ['Guru' => ['A']],
            'timing' => 'Segera',
        ],
        'signature.step_waiting' => [
            'label' => 'Step TTD menunggu penanda tangan internal',
            'audiences' => ['Kaprog jurusan' => ['A'], 'Kepsek' => ['A', 'E']],
            'timing' => 'Segera',
        ],
        'signature.external_link_issued' => [
            'label' => 'Tautan TTD 3/4 diterbitkan',
            'audiences' => ['Pembimbing / Kepala Industri' => ['E']],
            'timing' => 'Segera',
        ],
        'signature.external_reminder' => [
            'label' => 'Pengingat penanda tangan eksternal belum merespons',
            'audiences' => ['Pembimbing / Kepala Industri' => ['E']],
            'timing' => 'Tiap 3 hari kerja',
        ],
        'signature.external_stuck' => [
            'label' => 'Step eksternal macet',
            'audiences' => ['Hubin' => ['A']],
            'timing' => 'Segera',
        ],
        'signature.external_unverified' => [
            'label' => 'Signer industri belum terverifikasi saat rantai tiba',
            'audiences' => ['Hubin' => ['A', 'E']],
            'timing' => 'Segera',
        ],
        'signature.rejected' => [
            'label' => 'Reject TTD (dengan catatan)',
            'audiences' => ['Siswa' => ['A', 'E'], 'Guru' => ['A']],
            'timing' => 'Segera',
        ],
        'report.legit' => [
            'label' => 'Laporan legit',
            'audiences' => ['Siswa' => ['A'], 'Kaprog jurusan' => ['A']],
            'timing' => 'Segera',
        ],
        'flow.stuck' => [
            'label' => 'Pengajuan/laporan macet > X hari kerja',
            'audiences' => ['Kaprog jurusan' => ['A']],
            'timing' => 'Harian, pasif',
        ],
        'defense.scheduled' => [
            'label' => 'Jadwal sidang dibuat atau berubah',
            'audiences' => ['Siswa' => ['A', 'E'], 'Penguji' => ['E']],
            'timing' => 'Segera',
        ],
        'defense.score_submitted' => [
            'label' => 'Nilai sidang disubmit',
            'audiences' => ['Kaprog jurusan' => ['A']],
            'timing' => 'Segera',
        ],
        'assessment.lock_opened' => [
            'label' => 'Kunci nilai dibuka (revisi)',
            'audiences' => ['Penguji' => ['E']],
            'timing' => 'Segera',
        ],
        'industry.window_opened' => [
            'label' => 'Jendela penilaian industri terbuka',
            'audiences' => ['Guru' => ['A']],
            'timing' => 'Saat jendela mulai',
        ],
        'industry.link_reminder' => [
            'label' => 'Pengingat H-7 tautan penilaian industri belum dibuat',
            'audiences' => ['Guru' => ['A', 'E']],
            'timing' => 'Harian',
        ],
        'final_grade.released' => [
            'label' => 'Nilai akhir dirilis',
            'audiences' => ['Siswa' => ['A', 'E']],
            'timing' => 'Saat dirilis',
        ],
        'certificate.issued' => [
            'label' => 'Surat keterangan PKL terbit',
            'audiences' => ['Siswa' => ['A']],
            'timing' => 'Segera',
        ],
    ];
}

it('M1.6-1: mirrors the PRD A8 notification matrix', function () {
    $expected = prdNotificationMatrix();
    $events = config('notifications.events');

    expect($events)->toBeArray()->toHaveCount(29);
    expect($expected)->toHaveCount(29);

    $actual = [];

    foreach ($events as $event => $definition) {
        $audiences = [];

        foreach ($definition['audiences'] as $audience => $channels) {
            $audiences[NotificationAudience::from($audience)->label()] = $channels;
        }

        $actual[$event] = [
            'label' => $definition['label'],
            'audiences' => $audiences,
            'timing' => $definition['timing']->label(),
        ];
    }

    expect($actual)->toBe($expected);
})->group('M1.6-1');

it('M1.6-1: maps A to database and E to the mail channel', function () {
    expect(config('notifications.channels'))->toBe([
        'A' => 'database',
        'E' => 'mail',
    ])->and(config('notifications.mail_queue'))->toBe('mail');
})->group('M1.6-1');
