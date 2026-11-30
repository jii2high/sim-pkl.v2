<?php

use App\Enums\FileCategory;

/*
|--------------------------------------------------------------------------
| Upload limits (TRD §11.3)
|--------------------------------------------------------------------------
|
| Extension allow-list and size ceiling per file category. The server checks
| extension, the real MIME from finfo, and the size; the client-side `accept`
| is only a hint. `[ASUMSI]` sizes come from TRD §11.3.
|
| The TTD Kepala Sekolah is an image because it is embedded directly into the
| letter PDF; a PDF signature would not render.
|
*/

$mimes = [
    'pdf' => ['application/pdf'],
    'doc' => ['application/msword', 'application/vnd.ms-office', 'application/x-ole-storage'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    'png' => ['image/png'],
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
    'csv' => ['text/csv', 'text/plain', 'application/csv'],
];

return [
    'mimes' => $mimes,

    'categories' => [
        FileCategory::Surat->value => [
            'extensions' => ['pdf'],
            'max_kb' => 20480,
        ],
        FileCategory::SuratBalasan->value => [
            'extensions' => ['pdf', 'doc', 'docx'],
            'max_kb' => 10240,
        ],
        FileCategory::TtdKepsek->value => [
            'extensions' => ['png', 'jpg', 'jpeg'],
            'max_kb' => 5120,
        ],
        FileCategory::DokumentasiVisitasi->value => [
            'extensions' => ['jpg', 'jpeg', 'png'],
            'max_kb' => 5120,
        ],
        FileCategory::Bimbingan->value => [
            'extensions' => ['pdf', 'doc', 'docx'],
            'max_kb' => 10240,
        ],
        FileCategory::UmpanBalik->value => [
            'extensions' => ['pdf', 'doc', 'docx'],
            'max_kb' => 10240,
        ],
        FileCategory::Laporan->value => [
            'extensions' => ['pdf'],
            'max_kb' => 20480,
        ],
        FileCategory::LembarPengesahan->value => [
            'extensions' => ['pdf'],
            'max_kb' => 20480,
        ],
        FileCategory::BuktiTtdBasah->value => [
            'extensions' => ['pdf', 'jpg', 'jpeg', 'png'],
            'max_kb' => 10240,
        ],
        FileCategory::Impor->value => [
            'extensions' => ['xlsx', 'csv'],
            'max_kb' => 10240,
        ],
    ],
];
