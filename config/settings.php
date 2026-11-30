<?php

/*
|--------------------------------------------------------------------------
| Settings keys (PRD BR-80, TRD §6.3)
|--------------------------------------------------------------------------
|
| One entry per key stored in the `settings` table. `default` is what the
| Base/SettingSeeder writes and what SettingsRepository falls back to when a
| key is missing; `int` bounds are enforced when Hubin edits the value.
|
| Keys must stay in sync with docs/schema.sql (settings) and the values in
| docs/Milestone.md §1.2 / Task 1.5. Changing a key name is a migration.
|
*/

return [
    'stuck_days' => [
        'int' => true,
        'default' => 10,
        'min' => 1,
        'max' => 365,
        'label' => 'Ambang macet (hari kerja)',
    ],

    'quota_default' => [
        'int' => true,
        'default' => 6,
        'min' => 1,
        'max' => 999,
        'label' => 'Kuota default per perusahaan dan periode',
    ],

    'external_link_days' => [
        'int' => true,
        'default' => 7,
        'min' => 1,
        'max' => 90,
        'label' => 'Masa berlaku tautan eksternal (hari)',
    ],

    'otp_minutes' => [
        'int' => true,
        'default' => 5,
        'min' => 1,
        'max' => 60,
        'label' => 'Masa berlaku OTP (menit)',
    ],

    'otp_max_attempts' => [
        'int' => true,
        'default' => 3,
        'min' => 1,
        'max' => 10,
        'label' => 'Percobaan OTP maksimum',
    ],

    'external_session_hours' => [
        'int' => true,
        'default' => 24,
        'min' => 1,
        'max' => 168,
        'label' => 'Masa sesi portal eksternal (jam)',
    ],

    'defense_slot_minutes' => [
        'int' => true,
        'default' => 30,
        'min' => 5,
        'max' => 240,
        'label' => 'Durasi slot sidang default (menit)',
    ],

    'visit_validity_days' => [
        'int' => true,
        'default' => 7,
        'min' => 1,
        'max' => 90,
        'label' => 'Masa berlaku surat tugas visitasi (hari)',
    ],

    // Read-only through the UI until the school confirms its retention policy
    // (TRD §17.8). Never turned on without written confirmation.
    'retention_enabled' => [
        'bool' => true,
        'default' => false,
        'label' => 'Retensi data (nonaktif sampai kebijakan dikonfirmasi)',
    ],

    // File id of the uploaded Kepala Sekolah signature scan (BR-17). Set by
    // UploadPrincipalSignature, never edited as free text.
    'principal_scan_file_id' => [
        'int' => true,
        'default' => null,
        'nullable' => true,
        'label' => 'Berkas scan TTD Kepala Sekolah',
    ],

    'letter_number_format.pengantar' => [
        'format' => true,
        'default' => '421.5/{no:4}{sisipan}/SMKN.1-CADISDIK WIL 3',
        'label' => 'Format nomor surat pengantar',
    ],

    'letter_number_format.tugas' => [
        'format' => true,
        'default' => '{no:4}{sisipan}/KPG.11.01/SMKN.1-CADISDIK WIL 3',
        'label' => 'Format nomor surat tugas',
    ],

    // OQ-4: the school has not supplied its real numbering yet. Publishing is
    // refused while the format is still this placeholder.
    'letter_number_format.keterangan' => [
        'format' => true,
        'default' => 'BELUM-DIISI/{no:4}{sisipan}',
        'label' => 'Format nomor surat keterangan PKL',
    ],
];
