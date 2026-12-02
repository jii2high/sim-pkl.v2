<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * surat_pengantar_terbit → menunggu_balasan_perusahaan (PRD §5). The owning
 * student confirms the cover letter was handed to the company; only then may a
 * reply be uploaded (AC-70).
 */
final class MarkLetterDelivered
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Application $application): Application
    {
        return DB::transaction(function () use ($application): Application {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::SuratPengantarTerbit) {
                abort(409, 'Surat pengantar belum terbit atau sudah ditandai diserahkan.');
            }

            $locked->forceFill([
                'status' => ApplicationStatus::MenungguBalasanPerusahaan,
                'letter_delivered_at' => now(),
            ])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => $actor->id,
                'actor_role' => (string) session('active_role'),
                'action' => 'letter_delivered',
                'status_from' => ApplicationStatus::SuratPengantarTerbit,
                'status_to' => ApplicationStatus::MenungguBalasanPerusahaan,
            ]);

            $this->audit->log(
                action: 'application.letter_delivered',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => ApplicationStatus::SuratPengantarTerbit->value],
                new: ['status' => ApplicationStatus::MenungguBalasanPerusahaan->value],
            );

            return $locked;
        }, 3);
    }
}
