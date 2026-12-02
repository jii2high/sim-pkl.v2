<?php

namespace App\Policies;

use App\Enums\FileCategory;
use App\Enums\Role;
use App\Models\Application;
use App\Models\File;
use App\Models\GuidanceEntry;
use App\Models\Letter;
use App\Models\Report;
use App\Models\ReportApprovalEvent;
use App\Models\ReportVersion;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who may read a stored file (TRD §7.2, §11.3). The uploader always may; Hubin
 * reaches every file. M5 adds the category branches: a student's guidance and
 * company reply are readable by the supervisors and Kaprog whose data scope
 * covers the owning application, and a visitation photo by its issuing teacher
 * or the Kaprog of the supervised major.
 */
class FilePolicy extends BasePolicy
{
    public function view(User $actor, File $file): bool
    {
        if ($file->uploaded_by === $actor->id) {
            return true;
        }

        $role = $this->activeRole();

        if ($role === null) {
            return false;
        }

        if ($role === Role::Hubin) {
            return true;
        }

        return match ($file->category) {
            FileCategory::Bimbingan, FileCategory::UmpanBalik => $this->guidanceVisible($actor, $role, $file),
            FileCategory::SuratBalasan => $this->replyVisible($actor, $role, $file),
            FileCategory::DokumentasiVisitasi => $this->visitationVisible($actor, $role, $file),
            FileCategory::Laporan => $this->reportVisible($actor, $role, $this->reportIdForVersion($file)),
            FileCategory::LembarPengesahan => $this->reportVisible($actor, $role, $this->reportIdForSheet($file)),
            FileCategory::BuktiTtdBasah => $this->reportVisible($actor, $role, $this->reportIdForProof($file)),
            default => false,
        };
    }

    /**
     * A report file is readable by the roles whose report data scope covers the
     * owning report (M6): the student, the supervisor, the Kaprog of the major,
     * Kepala Sekolah, and Hubin.
     */
    private function reportVisible(User $actor, Role $role, ?int $reportId): bool
    {
        return $reportId !== null
            && (new VisibleTo($actor, $role))->reports()->whereKey($reportId)->exists();
    }

    private function reportIdForVersion(File $file): ?int
    {
        return $this->toId(ReportVersion::query()->where('file_id', $file->id)->value('report_id'));
    }

    private function reportIdForSheet(File $file): ?int
    {
        return $this->toId(Report::query()->where('approval_sheet_file_id', $file->id)->value('id'));
    }

    private function reportIdForProof(File $file): ?int
    {
        return $this->toId(ReportApprovalEvent::query()->where('proof_file_id', $file->id)->value('report_id'));
    }

    private function toId(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }

    private function guidanceVisible(User $actor, Role $role, File $file): bool
    {
        $applicationId = GuidanceEntry::query()
            ->where(fn (Builder $query): Builder => $query
                ->where('student_file_id', $file->id)
                ->orWhere('feedback_file_id', $file->id))
            ->value('application_id');

        return $applicationId !== null
            && $this->applicationVisible($actor, $role, (int) $applicationId);
    }

    private function replyVisible(User $actor, Role $role, File $file): bool
    {
        $applicationId = Application::query()
            ->where('company_reply_file_id', $file->id)
            ->value('id');

        return $applicationId !== null
            && $this->applicationVisible($actor, $role, (int) $applicationId);
    }

    private function visitationVisible(User $actor, Role $role, File $file): bool
    {
        $letter = Letter::query()
            ->whereHas('documents', fn (Builder $query): Builder => $query->where('file_id', $file->id))
            ->first();

        if (! $letter instanceof Letter) {
            return false;
        }

        if ($letter->supervisor_user_id === $actor->id) {
            return true;
        }

        return (new VisibleTo($actor, $role))->applications()
            ->whereHas('letterItems', fn (Builder $query): Builder => $query->where('letter_id', $letter->id))
            ->exists();
    }

    private function applicationVisible(User $actor, Role $role, int $applicationId): bool
    {
        return (new VisibleTo($actor, $role))->applications()
            ->whereKey($applicationId)
            ->exists();
    }
}
