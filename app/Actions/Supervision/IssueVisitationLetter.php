<?php

namespace App\Actions\Supervision;

use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Enums\Role;
use App\Models\Application;
use App\Models\CompanyPeriod;
use App\Models\Letter;
use App\Models\LetterItem;
use App\Models\User;
use App\Services\Documents\LetterNumberAllocator;
use App\Services\Documents\LetterPdfWriter;
use App\Services\Documents\LetterRenderer;
use App\Services\Documents\PrincipalProfile;
use App\Services\Documents\QrGenerator;
use App\Services\Notifications\NotifyEvent;
use App\Services\Scope\VisibleTo;
use App\Services\Settings\SettingsRepository;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Issues a visitation letter for a teacher at a company (BR-48, AC-43). The
 * teacher must already supervise at that company; validity is `visit_validity_days`
 * inclusive days through 23:59:59 WIB (TRD §9.7). Everything, including the
 * PDF, runs in one transaction.
 */
final class IssueVisitationLetter
{
    public function __construct(
        private readonly LetterNumberAllocator $numbers,
        private readonly PrincipalProfile $principal,
        private readonly QrGenerator $qr,
        private readonly LetterRenderer $renderer,
        private readonly LetterPdfWriter $pdfs,
        private readonly SettingsRepository $settings,
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
    ) {}

    public function handle(int $companyPeriodId, int $teacherUserId, string $startDate): Letter
    {
        return DB::transaction(function () use ($companyPeriodId, $teacherUserId, $startDate): Letter {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $period = CompanyPeriod::query()
                ->with(['company', 'academicYear'])
                ->findOrFail($companyPeriodId);

            $teacher = User::query()->with('staffProfile')->findOrFail($teacherUserId);

            $scope = new VisibleTo($actor, Role::Kaprog);

            if (! $scope->teacherHasActiveAssignmentAtCompanyPeriod($teacherUserId, $period->id)) {
                throw ValidationException::withMessages([
                    'teacher_user_id' => 'Guru tidak membimbing siswa di perusahaan ini, jadi tidak dapat diberi surat visitasi.',
                ]);
            }

            $principal = $this->principal->current();
            $days = max(1, $this->settings->int('visit_validity_days'));

            $validFrom = Carbon::parse($startDate)->startOfDay();
            $validUntil = $validFrom->copy()->addDays($days - 1)->setTime(23, 59, 59);

            $members = Application::query()
                ->where('company_period_id', $period->id)
                ->whereHas('supervisorAssignments', fn ($query) => $query
                    ->where('teacher_user_id', $teacherUserId)
                    ->whereNull('ended_at'))
                ->with(['student.user', 'classroom'])
                ->get()
                ->sortBy(fn (Application $application): string => $application->student->user->name)
                ->values();

            $number = $this->numbers->next($period->academic_year_id, 'tugas');
            $token = Str::random(32);
            $issuedAt = now();

            $pdf = $this->renderer->render('letters.surat-tugas-visitasi', [
                'letterNumber' => $number->letterNumber,
                'issuedAt' => $issuedAt,
                'company' => $period->company,
                'members' => $members,
                'teacher' => [
                    'name' => $teacher->name,
                    'nip' => $teacher->staffProfile?->nip,
                    'rank_title' => $teacher->staffProfile?->rank_title,
                ],
                'principal' => $principal,
                'qrDataUri' => $this->qr->dataUri(url('/verifikasi/'.$token)),
            ]);

            $file = $this->pdfs->write($pdf, $actor);

            $letter = Letter::create([
                'letter_type' => LetterType::TugasVisitasi,
                'number_kind' => 'tugas',
                'academic_year_id' => $period->academic_year_id,
                'company_period_id' => $period->id,
                'supervisor_user_id' => $teacherUserId,
                'sequence_no' => $number->sequenceNo,
                'sequence_suffix' => $number->sequenceSuffix,
                'letter_number' => $number->letterNumber,
                'verification_token_hash' => hash('sha256', $token),
                'status' => LetterStatus::Berlaku,
                'valid_from' => $validFrom,
                'valid_until' => $validUntil,
                'pdf_file_id' => $file->id,
                'principal_signature_file_id' => $principal['signature_file_id'],
                'issued_at' => $issuedAt,
                'issued_by' => $actor->id,
            ]);

            foreach ($members as $member) {
                LetterItem::create([
                    'letter_id' => $letter->id,
                    'application_id' => $member->id,
                ]);
            }

            $this->audit->log(
                action: 'letter.visit_assignment.issued',
                subjectType: Letter::class,
                subjectId: $letter->id,
                new: [
                    'letter_number' => $letter->letter_number,
                    'company_period_id' => $period->id,
                    'supervisor_user_id' => $teacherUserId,
                    'valid_from' => $validFrom->toDateTimeString(),
                    'valid_until' => $validUntil->toDateTimeString(),
                ],
            );

            $this->notify->dispatch(
                'letter.visit_assignment_issued',
                $letter,
                ['supervisor' => collect([$teacher])],
                [
                    'title' => 'Surat tugas visitasi terbit',
                    'body' => "Surat visitasi {$letter->letter_number} berlaku sampai ".$validUntil->translatedFormat('j F Y H:i').' WIB.',
                    'url' => route('surat-tugas.index', ['tab' => 'visitasi']),
                ],
            );

            return $letter;
        }, 3);
    }
}
