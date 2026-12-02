<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Models\Letter;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * menunggu_surat_pengantar → surat_pengantar_terbit (PRD §5). The only class
 * outside `Actions\Application`'s siblings allowed to move the application, so
 * the letter action calls this inside its own transaction instead of writing
 * the status itself.
 */
final class MarkIntroductionLetterIssued
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Application $application, Letter $letter): Application
    {
        return DB::transaction(function () use ($application, $letter): Application {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::MenungguSuratPengantar) {
                abort(409, 'Pengajuan ini tidak menunggu surat pengantar.');
            }

            $locked->forceFill(['status' => ApplicationStatus::SuratPengantarTerbit])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => Auth::id(),
                'actor_role' => (string) session('active_role'),
                'action' => 'introduction_letter_issued',
                'status_from' => ApplicationStatus::MenungguSuratPengantar,
                'status_to' => ApplicationStatus::SuratPengantarTerbit,
                'metadata' => [
                    'letter_id' => $letter->id,
                    'letter_number' => $letter->letter_number,
                ],
            ]);

            $this->audit->log(
                action: 'application.introduction_letter_issued',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => ApplicationStatus::MenungguSuratPengantar->value],
                new: [
                    'status' => ApplicationStatus::SuratPengantarTerbit->value,
                    'letter_id' => $letter->id,
                    'letter_number' => $letter->letter_number,
                ],
            );

            return $locked;
        });
    }
}
