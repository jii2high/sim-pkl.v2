<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Generates the import sheets used by the M2.2 tests instead of committing a
 * binary fixture (the plan asks for a generator, not hand-typed fixtures).
 */
final class ImportSheet
{
    /**
     * @param  list<string>  $headings
     * @param  list<array<int, mixed>>  $rows
     */
    public static function xlsx(array $headings, array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headings, null, 'A1');

        foreach ($rows as $index => $row) {
            $sheet->fromArray($row, null, 'A'.($index + 2));
        }

        $path = (string) tempnam(sys_get_temp_dir(), 'impor-');
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile(
            $path,
            'impor-siswa.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    public static function studentHeadings(): array
    {
        return ['nis', 'nama', 'kelas', 'jurusan', 'nisn', 'alamat', 'hp', 'email'];
    }

    public static function staffHeadings(): array
    {
        return ['nama', 'email', 'nip', 'pangkat'];
    }

    public static function companyHeadings(): array
    {
        return ['nama', 'alamat', 'email', 'website', 'telepon', 'kontak'];
    }

    /**
     * @return list<array<int, mixed>>
     */
    public static function studentRows(int $count, string $prefix = 'Siswa'): array
    {
        $rows = [];

        for ($index = 1; $index <= $count; $index++) {
            $rows[] = [
                '1000'.str_pad((string) $index, 6, '0', STR_PAD_LEFT),
                $prefix.' '.$index,
                'X PPLG 1',
                'PPLG',
                '2000'.str_pad((string) $index, 6, '0', STR_PAD_LEFT),
                'Jl. Contoh No. '.$index,
                '0812'.str_pad((string) $index, 6, '0', STR_PAD_LEFT),
                'siswa'.$index.'@smkn1kotabekasi.sch.id',
            ];
        }

        return $rows;
    }
}
