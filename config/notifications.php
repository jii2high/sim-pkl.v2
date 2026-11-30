<?php

use App\Enums\NotificationAudience;
use App\Enums\NotificationTiming;

/*
|--------------------------------------------------------------------------
| Notification matrix (PRD 8 / A8)
|--------------------------------------------------------------------------
|
| One entry per PRD row. Actions pass the key to NotifyEvent::dispatch(); the
| `audiences` map lists who receives the event and the channels each audience
| gets ("A" in-app database row, "E" email on the `mail` queue). The matrix
| test compares this file with the PRD table, so keys and labels are stable.
|
| Only plain data lives here (enums and class-strings), never closures, so
| `config:cache` keeps working.
|
*/

return [
    'channels' => [
        'A' => 'database',
        'E' => 'mail',
    ],

    // Every notification email rides one throttled queue (TRD 13.1, 12.2).
    'mail_queue' => 'mail',

    'events' => [
        'account.created' => [
            'label' => 'Akun dibuat / tautan atur password dikirim ulang',
            'audiences' => [
                NotificationAudience::Self->value => ['E'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'application.submitted' => [
            'label' => 'Pengajuan disubmit',
            'audiences' => [
                NotificationAudience::MajorHead->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'application.major_head_approved' => [
            'label' => 'Disetujui Kaprog',
            'audiences' => [
                NotificationAudience::Homeroom->value => ['A'],
                NotificationAudience::Student->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'application.rejected' => [
            'label' => 'Ditolak Kaprog/Walas (dengan catatan)',
            'audiences' => [
                NotificationAudience::Student->value => ['A', 'E'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'letter.cover_issued' => [
            'label' => 'Surat pengantar terbit',
            'audiences' => [
                NotificationAudience::Student->value => ['A', 'E'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'letter.reply_uploaded' => [
            'label' => 'Surat balasan diunggah',
            'audiences' => [
                NotificationAudience::MajorHead->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'application.company_response' => [
            'label' => 'Diterima (sedang_pkl) / ditolak perusahaan / tidak ada balasan',
            'audiences' => [
                NotificationAudience::Student->value => ['A', 'E'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'student.withdrawn' => [
            'label' => 'Siswa ditandai mundur',
            'audiences' => [
                NotificationAudience::Student->value => ['A', 'E'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'supervision.assigned' => [
            'label' => 'Plotting guru atau ganti guru',
            'audiences' => [
                NotificationAudience::Supervisor->value => ['A', 'E'],
                NotificationAudience::Student->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'letter.assignment_issued' => [
            'label' => 'Surat tugas terbit atau terbit ulang',
            'audiences' => [
                NotificationAudience::Supervisor->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'letter.visit_assignment_issued' => [
            'label' => 'Surat tugas visitasi terbit',
            'audiences' => [
                NotificationAudience::Supervisor->value => ['A', 'E'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'guidance.uploaded' => [
            'label' => 'Bimbingan diunggah / feedback diberikan',
            'audiences' => [
                NotificationAudience::Supervisor->value => ['A'],
                NotificationAudience::Student->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'guidance.teacher_inactive' => [
            'label' => 'Guru belum merespons 3 hari kerja',
            'audiences' => [
                NotificationAudience::Supervisor->value => ['A'],
            ],
            'timing' => NotificationTiming::DailyPassive,
        ],

        'guidance.final_section_marked' => [
            'label' => 'Bagian Akhir ditandai',
            'audiences' => [
                NotificationAudience::Supervisor->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'signature.step_waiting' => [
            'label' => 'Step TTD menunggu penanda tangan internal',
            'audiences' => [
                NotificationAudience::MajorHead->value => ['A'],
                NotificationAudience::Principal->value => ['A', 'E'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'signature.external_link_issued' => [
            'label' => 'Tautan TTD 3/4 diterbitkan',
            'audiences' => [
                NotificationAudience::ExternalSigner->value => ['E'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'signature.external_reminder' => [
            'label' => 'Pengingat penanda tangan eksternal belum merespons',
            'audiences' => [
                NotificationAudience::ExternalSigner->value => ['E'],
            ],
            'timing' => NotificationTiming::EveryThreeBusinessDays,
        ],

        'signature.external_stuck' => [
            'label' => 'Step eksternal macet',
            'audiences' => [
                NotificationAudience::Hubin->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'signature.external_unverified' => [
            'label' => 'Signer industri belum terverifikasi saat rantai tiba',
            'audiences' => [
                NotificationAudience::Hubin->value => ['A', 'E'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'signature.rejected' => [
            'label' => 'Reject TTD (dengan catatan)',
            'audiences' => [
                NotificationAudience::Student->value => ['A', 'E'],
                NotificationAudience::Supervisor->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'report.legit' => [
            'label' => 'Laporan legit',
            'audiences' => [
                NotificationAudience::Student->value => ['A'],
                NotificationAudience::MajorHead->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'flow.stuck' => [
            'label' => 'Pengajuan/laporan macet > X hari kerja',
            'audiences' => [
                NotificationAudience::MajorHead->value => ['A'],
            ],
            'timing' => NotificationTiming::DailyPassive,
        ],

        'defense.scheduled' => [
            'label' => 'Jadwal sidang dibuat atau berubah',
            'audiences' => [
                NotificationAudience::Student->value => ['A', 'E'],
                NotificationAudience::Examiner->value => ['E'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'defense.score_submitted' => [
            'label' => 'Nilai sidang disubmit',
            'audiences' => [
                NotificationAudience::MajorHead->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'assessment.lock_opened' => [
            'label' => 'Kunci nilai dibuka (revisi)',
            'audiences' => [
                NotificationAudience::Examiner->value => ['E'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],

        'industry.window_opened' => [
            'label' => 'Jendela penilaian industri terbuka',
            'audiences' => [
                NotificationAudience::Supervisor->value => ['A'],
            ],
            'timing' => NotificationTiming::WindowStart,
        ],

        'industry.link_reminder' => [
            'label' => 'Pengingat H-7 tautan penilaian industri belum dibuat',
            'audiences' => [
                NotificationAudience::Supervisor->value => ['A', 'E'],
            ],
            'timing' => NotificationTiming::Daily,
        ],

        'final_grade.released' => [
            'label' => 'Nilai akhir dirilis',
            'audiences' => [
                NotificationAudience::Student->value => ['A', 'E'],
            ],
            'timing' => NotificationTiming::Released,
        ],

        'certificate.issued' => [
            'label' => 'Surat keterangan PKL terbit',
            'audiences' => [
                NotificationAudience::Student->value => ['A'],
            ],
            'timing' => NotificationTiming::Immediate,
        ],
    ],
];
