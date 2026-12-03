<?php

namespace Database\Seeders\Dev;

use App\Actions\Letter\IssueCompletionLetter;
use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Models\Application;
use App\Models\Letter;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Database\Seeders\OrderedSeeder;

/**
 * Local-only data for the M8.1 certificate gate. Builds on GradeGateSeeder,
 * gives the placeholder `keterangan` number format a real value (the default
 * stays `BELUM-DIISI`, so production still refuses to publish), and issues one
 * certificate so the visual gate has a PDF to capture.
 */
class CompletionLetterGateSeeder extends OrderedSeeder
{
    public int $priority = 236;

    public function run(): void
    {
        $this->call(GradeGateSeeder::class);

        app(SettingsRepository::class)->put(
            'letter_number_format.keterangan',
            '421.5/{no:4}{sisipan}/SMKN.1-CADISDIK WIL 3',
        );

        $hubin = User::query()->where('email', 'hubin@smkn1kotabekasi.sch.id')->first();
        $application = Application::query()
            ->whereHas('finalGrades', fn ($query) => $query
                ->where('is_current', true)
                ->whereNotNull('released_at'))
            ->orderBy('id')
            ->first();

        if (! $hubin instanceof User || ! $application instanceof Application) {
            return;
        }

        $hasCertificate = Letter::query()
            ->where('letter_type', LetterType::Keterangan->value)
            ->where('status', LetterStatus::Berlaku->value)
            ->whereHas('items', fn ($query) => $query->where('application_id', $application->id))
            ->exists();

        if ($hasCertificate) {
            return;
        }

        app(IssueCompletionLetter::class)->issue($application->id, $hubin);
    }
}
