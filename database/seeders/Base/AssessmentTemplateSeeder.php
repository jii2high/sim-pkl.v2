<?php

namespace Database\Seeders\Base;

use App\Enums\Role;
use App\Models\AssessmentForm;
use App\Models\AssessmentItem;
use App\Models\AssessmentSection;
use App\Models\Major;
use App\Models\User;
use App\Support\MajorAlias;
use Database\Seeders\OrderedSeeder;
use RuntimeException;

/**
 * BR-44, M7.1: the two school templates (PPLG/RPL and DKV). Templates are
 * global reference forms (`academic_year_id = NULL`) and are never edited in
 * place; a Kaprog duplicates one into a major + period. DKV keeps the long
 * "ELEMEN" item descriptions from the school form, while PPLG enables the
 * attendance and notes options (BR-97, AC-77).
 */
class AssessmentTemplateSeeder extends OrderedSeeder
{
    public int $priority = 41;

    public function run(): void
    {
        $creator = $this->creator();

        $this->ensureTemplate('PPLG', $creator, [
            [
                'title' => 'SOFT SKILL',
                'items' => [
                    'Etika Berkomunikasi secara lisan dan tulisan',
                    'Integritas dan Disiplin',
                    'Kemauan, motivasi, kualitas, dan inisiatif kerja',
                    'Mandiri tanpa ketergantungan dan kerja sama dalam tim',
                    'Kepedulian Sosial dan Lingkungan',
                    'Berperilaku sopan, menghormati, dan taat pada norma, K3LH, serta POS.',
                ],
            ],
            [
                'title' => 'KOMPETENSI TEKNIS',
                'items' => [
                    'Sistem Komputer',
                    'Komputer dan Jaringan Dasar',
                    'Dasar Pemrograman',
                    'UI / UX Design',
                    'Perencanaan Perangkat Lunak',
                    'Basis Data',
                    'Pemrograman Berorientasi Obyek',
                    'Pemrograman Web',
                    'Pemrograman Perangkat Lunak Bergerak (Mobile Apps)',
                ],
            ],
        ], true);

        $this->ensureTemplate('DKV', $creator, [
            [
                'title' => 'UMUM',
                'description' => 'Pada akhir fase F, peserta didik mampu menginternalisasikan soft skills, menerapkan, meningkatkan, dan mengembangkan hard skills di dunia kerja serta mempunyai kesiapan kemandirian dalam berwirausaha.',
                'items' => [],
            ],
            [
                'title' => 'ELEMEN',
                'items' => [
                    [
                        'label' => 'Internalisasi dan Penerapan Soft Skill',
                        'description' => 'Pada akhir fase F, peserta didik mampu menerapkan etika berkomunikasi secara lisan dan tulisan, integritas antara lain jujur, disiplin, komunikasi, dan tanggung jawab, etos kerja, bekerja secara mandiri dan/atau bekerja di dalam tim, kepedulian sosial dan lingkungan, serta ketaatan terhadap norma, K3LH, dan POS yang berlaku di dunia kerja.',
                    ],
                    [
                        'label' => 'Penerapan Hard Skill',
                        'description' => 'Pada akhir fase F, peserta didik mampu menerapkan kompetensi teknis pada pekerjaan sesuai POS yang berlaku di dunia kerja.',
                    ],
                    [
                        'label' => 'Peningkatan dan Pengembangan Hard Skill',
                        'description' => 'Pada akhir fase F, peserta didik mampu menerapkan kompetensi teknis baru dan/atau kompetensi teknis yang belum tuntas dipelajari sesuai konsentrasi keahlian.',
                    ],
                    [
                        'label' => 'Penyiapan Kemandirian Berwirausaha',
                        'description' => 'Pada akhir fase F, peserta didik mampu melakukan analisis usaha secara mandiri.',
                    ],
                ],
            ],
            [
                'title' => 'KOMPETENSI TEKNIS',
                'items' => [
                    'Wawasan Informatika',
                    'Menggunakan Perangkat Lunak Desain',
                    'Memahami Prinsip dan Dasar Desain',
                    'Menghasilkan Produk dan Karya Desain',
                    'Melakukan Presentasi Desain',
                ],
            ],
        ], false);
    }

    /**
     * @param  list<array{
     *     title: string,
     *     description?: string,
     *     items: list<string|array{label: string, description: string}>
     * }>  $sections
     */
    private function ensureTemplate(
        string $code,
        User $creator,
        array $sections,
        bool $hasAttendanceAndNotes,
    ): void {
        $major = Major::query()->where('code', $code)->first();

        if (! $major instanceof Major) {
            throw new RuntimeException(
                "Jurusan {$code} belum ada. Jalankan Base/MajorSeeder lebih dulu.",
            );
        }

        $form = AssessmentForm::query()->firstOrCreate(
            [
                'major_id' => $major->id,
                'assessor_type' => 'industry',
                'is_template' => true,
            ],
            [
                'academic_year_id' => null,
                'title' => 'Formulir Penilaian Prakerin - '.(MajorAlias::OFFICIAL[$code] ?? $major->name),
                'uses_time_allocation' => true,
                'has_attendance' => $hasAttendanceAndNotes,
                'has_notes' => $hasAttendanceAndNotes,
                'created_by' => $creator->id,
            ],
        );

        if (! $form->wasRecentlyCreated) {
            return;
        }

        foreach ($sections as $sectionIndex => $sectionData) {
            $section = AssessmentSection::query()->create([
                'form_id' => $form->id,
                'sort_order' => $sectionIndex,
                'title' => $sectionData['title'],
                'description' => $sectionData['description'] ?? null,
            ]);

            foreach ($sectionData['items'] as $itemIndex => $item) {
                $itemData = is_array($item)
                    ? $item
                    : ['label' => $item, 'description' => null];

                AssessmentItem::query()->create([
                    'form_id' => $form->id,
                    'section_id' => $section->id,
                    'sort_order' => $itemIndex,
                    'label' => $itemData['label'],
                    'description' => $itemData['description'] ?? null,
                ]);
            }
        }
    }

    /**
     * D6: the first active Hubin, then the first Kaprog, then any user. The
     * deploy runbook creates a Hubin before the Base seed; a bare database
     * fails loudly because `created_by` is NOT NULL.
     */
    private function creator(): User
    {
        $user = User::query()
            ->where('is_active', true)
            ->role(Role::Hubin->value)
            ->orderBy('id')
            ->first();

        $user ??= User::query()
            ->where('is_active', true)
            ->role(Role::Kaprog->value)
            ->orderBy('id')
            ->first();

        $user ??= User::query()->where('is_active', true)->orderBy('id')->first();

        if (! $user instanceof User) {
            throw new RuntimeException(
                'Belum ada user untuk created_by template. Jalankan app:create-hubin lebih dulu.',
            );
        }

        return $user;
    }
}
