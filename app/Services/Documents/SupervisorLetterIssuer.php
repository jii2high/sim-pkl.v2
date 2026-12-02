<?php

namespace App\Services\Documents;

use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Models\Application;
use App\Models\CompanyPeriod;
use App\Models\Letter;
use App\Models\LetterItem;
use App\Models\User;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Str;

/**
 * Issues (or re-issues) the supervisor assignment letter for one
 * (company period, teacher) pair (TRD §9.2, BR-12). It deliberately has no
 * transaction of its own: the caller wraps the change and the letter in one
 * transaction, so a PDF failure rolls the plot back and wastes no number.
 *
 * Any active letter for the pair is marked `digantikan` first to free the
 * generated `active_supervision_key` before the new row is inserted.
 */
final class SupervisorLetterIssuer
{
    public function __construct(
        private readonly LetterNumberAllocator $numbers,
        private readonly PrincipalProfile $principal,
        private readonly QrGenerator $qr,
        private readonly LetterRenderer $renderer,
        private readonly LetterPdfWriter $pdfs,
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
    ) {}

    public function issue(int $companyPeriodId, int $teacherUserId, User $actor): ?Letter
    {
        $period = CompanyPeriod::query()
            ->with(['company', 'academicYear'])
            ->findOrFail($companyPeriodId);

        $teacher = User::query()->with('staffProfile')->findOrFail($teacherUserId);
        $principal = $this->principal->current();

        $previous = Letter::query()
            ->where('letter_type', LetterType::TugasPembimbing->value)
            ->where('company_period_id', $period->id)
            ->where('supervisor_user_id', $teacherUserId)
            ->where('status', LetterStatus::Berlaku->value)
            ->lockForUpdate()
            ->get();

        foreach ($previous as $old) {
            $old->forceFill([
                'status' => LetterStatus::Digantikan,
                'status_reason' => 'digantikan',
            ])->save();
        }

        $members = Application::query()
            ->where('company_period_id', $period->id)
            ->whereHas('supervisorAssignments', fn ($query) => $query
                ->where('teacher_user_id', $teacherUserId)
                ->whereNull('ended_at'))
            ->with(['student.user', 'classroom'])
            ->get()
            ->sortBy(fn (Application $application): string => $application->student->user->name)
            ->values();

        if ($members->isEmpty()) {
            $this->audit->log(
                action: 'letter.assignment.retired',
                subjectType: Letter::class,
                subjectId: $previous->first()?->id,
                reason: 'Tidak ada siswa aktif pada pasangan guru/perusahaan ini.',
            );

            return null;
        }

        $number = $this->numbers->next($period->academic_year_id, 'tugas');
        $token = Str::random(32);
        $issuedAt = now();

        $pdf = $this->renderer->render('letters.surat-tugas-pembimbing', [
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
            'letter_type' => LetterType::TugasPembimbing,
            'number_kind' => 'tugas',
            'academic_year_id' => $period->academic_year_id,
            'company_period_id' => $period->id,
            'supervisor_user_id' => $teacherUserId,
            'sequence_no' => $number->sequenceNo,
            'sequence_suffix' => $number->sequenceSuffix,
            'letter_number' => $number->letterNumber,
            'verification_token_hash' => hash('sha256', $token),
            'status' => LetterStatus::Berlaku,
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

        foreach ($previous as $old) {
            $old->forceFill(['replaced_by_letter_id' => $letter->id])->save();

            $this->audit->log(
                action: 'letter.assignment.replaced',
                subjectType: Letter::class,
                subjectId: $old->id,
                old: ['status' => LetterStatus::Berlaku->value],
                new: [
                    'status' => LetterStatus::Digantikan->value,
                    'replaced_by_letter_id' => $letter->id,
                    'replacement_number' => $letter->letter_number,
                ],
                reason: 'digantikan',
            );
        }

        $this->audit->log(
            action: 'letter.assignment.issued',
            subjectType: Letter::class,
            subjectId: $letter->id,
            new: [
                'letter_number' => $letter->letter_number,
                'company_period_id' => $period->id,
                'supervisor_user_id' => $teacherUserId,
                'member_count' => $members->count(),
            ],
        );

        $this->notify->dispatch(
            'letter.assignment_issued',
            $letter,
            ['supervisor' => collect([$teacher])],
            [
                'title' => 'Surat tugas terbit',
                'body' => "Surat tugas {$letter->letter_number} untuk ".$period->company->name.' telah terbit.',
                'url' => route('letters.download', $letter->id),
            ],
        );

        return $letter;
    }
}
