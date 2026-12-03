<?php

namespace App\Actions\Letter;

use App\Enums\ApplicationStatus;
use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Enums\NotificationAudience;
use App\Models\Application;
use App\Models\FinalGrade;
use App\Models\GradingScheme;
use App\Models\Letter;
use App\Models\LetterItem;
use App\Models\User;
use App\Services\Documents\LetterNumber;
use App\Services\Documents\LetterNumberAllocator;
use App\Services\Documents\LetterPdfWriter;
use App\Services\Documents\LetterRenderer;
use App\Services\Documents\PrincipalProfile;
use App\Services\Documents\QrGenerator;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Surat Keterangan PKL (M8.1, BR-78). Publishing one active certificate per
 * application is gated on a released final grade (and, when the scheme sets a
 * threshold, on `is_pass`), a Kepala Sekolah signature scan, and a real
 * `keterangan` number format. The number, PDF, audit row, and notification all
 * live in one transaction, so a PDF failure rolls the number back (BR-15).
 */
final class IssueCompletionLetter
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

    public function issue(int $applicationId, User $actor): Letter
    {
        return DB::transaction(function () use ($applicationId, $actor): Letter {
            $principal = $this->principal->current();
            $application = $this->lockApplication($applicationId);
            $grade = $this->releasedGrade($application);
            $this->assertNoActiveCertificate($application);

            $number = $this->numbers->next($application->academic_year_id, 'keterangan');

            return $this->persist($application, $number, $principal, $grade, $actor, null, null);
        });
    }

    /**
     * M8.1-2 / BR-14: the old certificate becomes `digantikan` and the
     * replacement gets a new number; the PDF already issued is never changed.
     */
    public function issueReplacing(Application $application, Letter $old, string $reason, User $actor): Letter
    {
        return DB::transaction(function () use ($application, $old, $reason, $actor): Letter {
            $principal = $this->principal->current();
            $locked = $this->lockApplication($application->id);
            $grade = $this->releasedGrade($locked);

            $replaced = Letter::query()->whereKey($old->id)->lockForUpdate()->firstOrFail();

            if ($replaced->status !== LetterStatus::Berlaku) {
                abort(409, 'Surat keterangan ini sudah tidak berlaku dan tidak dapat diterbitkan ulang.');
            }

            $this->assertNoActiveCertificate($locked, $replaced);

            $number = $this->numbers->next($locked->academic_year_id, 'keterangan');

            return $this->persist($locked, $number, $principal, $grade, $actor, $replaced, $reason);
        });
    }

    private function lockApplication(int $applicationId): Application
    {
        return Application::query()
            ->with(['student.user', 'major', 'classroom', 'companyPeriod.company', 'academicYear'])
            ->lockForUpdate()
            ->findOrFail($applicationId);
    }

    /**
     * @throws ValidationException
     */
    private function releasedGrade(Application $application): FinalGrade
    {
        if (in_array($application->status->value, ApplicationStatus::inactiveValues(), true)) {
            throw ValidationException::withMessages([
                'application' => 'Surat keterangan tidak dapat diterbitkan untuk pengajuan yang tidak berlanjut.',
            ]);
        }

        $grade = FinalGrade::query()
            ->where('application_id', $application->id)
            ->where('is_current', true)
            ->lockForUpdate()
            ->first();

        if (! $grade instanceof FinalGrade || $grade->released_at === null) {
            throw ValidationException::withMessages([
                'application' => 'Nilai akhir belum dirilis. Surat keterangan hanya terbit setelah nilai dirilis.',
            ]);
        }

        $scheme = $grade->scheme;

        if ($scheme instanceof GradingScheme
            && $scheme->passing_score !== null
            && $grade->is_pass !== true) {
            throw ValidationException::withMessages([
                'application' => 'Nilai akhir belum memenuhi ambang lulus, surat keterangan tidak dapat diterbitkan.',
            ]);
        }

        return $grade;
    }

    private function assertNoActiveCertificate(Application $application, ?Letter $except = null): void
    {
        $query = Letter::query()
            ->where('letter_type', LetterType::Keterangan->value)
            ->where('status', LetterStatus::Berlaku->value)
            ->whereHas('items', fn (Builder $q): Builder => $q->where('application_id', $application->id));

        if ($except instanceof Letter) {
            $query->whereKeyNot($except->id);
        }

        if ($query->lockForUpdate()->exists()) {
            abort(409, 'Siswa ini sudah memiliki surat keterangan yang berlaku.');
        }
    }

    /**
     * @param  array{name: string, rank_title: string, nip: string, signature_file_id: int, signature_data_uri: string}  $principal
     */
    private function persist(
        Application $application,
        LetterNumber $number,
        array $principal,
        FinalGrade $grade,
        User $actor,
        ?Letter $replacing,
        ?string $reason,
    ): Letter {
        $token = Str::random(32);
        $issuedAt = now();

        $pdf = $this->renderer->render('letters.surat-keterangan', [
            'letterNumber' => $number->letterNumber,
            'issuedAt' => $issuedAt,
            'application' => $application,
            'student' => $application->student,
            'finalScore' => $this->formatScore($grade->final_score),
            'isPass' => $grade->is_pass,
            'principal' => $principal,
            'qrDataUri' => $this->qr->dataUri(url('/verifikasi/'.$token)),
        ]);

        $file = $this->pdfs->write($pdf, $actor);

        $letter = Letter::create([
            'letter_type' => LetterType::Keterangan,
            'number_kind' => 'keterangan',
            'academic_year_id' => $application->academic_year_id,
            'company_period_id' => $application->company_period_id,
            'supervisor_user_id' => null,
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

        LetterItem::create([
            'letter_id' => $letter->id,
            'application_id' => $application->id,
        ]);

        if ($replacing instanceof Letter) {
            $replacing->forceFill([
                'status' => LetterStatus::Digantikan,
                'status_reason' => $reason,
                'replaced_by_letter_id' => $letter->id,
            ])->save();

            $this->audit->log(
                action: 'letter.completion.replaced',
                subjectType: Letter::class,
                subjectId: $replacing->id,
                old: ['status' => LetterStatus::Berlaku->value],
                new: [
                    'status' => LetterStatus::Digantikan->value,
                    'replaced_by_letter_id' => $letter->id,
                    'replacement_number' => $letter->letter_number,
                ],
                reason: $reason,
            );
        }

        $this->audit->log(
            action: 'letter.completion.issued',
            subjectType: Letter::class,
            subjectId: $letter->id,
            new: [
                'letter_number' => $letter->letter_number,
                'sequence_no' => $number->sequenceNo,
                'sequence_suffix' => $number->sequenceSuffix,
                'application_id' => $application->id,
                'final_score' => $this->formatScore($grade->final_score),
                'is_pass' => $grade->is_pass,
                'replacement' => $replacing instanceof Letter,
            ],
        );

        $this->notify->dispatch(
            'certificate.issued',
            $letter,
            [
                NotificationAudience::Student->value => [$application->student->user],
            ],
            [
                'title' => 'Surat keterangan PKL terbit',
                'body' => "Surat keterangan {$letter->letter_number} sudah dapat diunduh di Dokumen Saya.",
                'url' => url('/dokumen-saya'),
            ],
        );

        return $letter;
    }

    private function formatScore(string $score): string
    {
        return number_format((float) $score, 2, ',', '.');
    }
}
