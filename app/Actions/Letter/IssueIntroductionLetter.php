<?php

namespace App\Actions\Letter;

use App\Actions\Application\MarkIntroductionLetterIssued;
use App\Enums\ApplicationStatus;
use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Enums\NotificationAudience;
use App\Models\IntroductionGroup;
use App\Models\IntroductionGroupMember;
use App\Models\Letter;
use App\Models\LetterItem;
use App\Models\User;
use App\Services\Applications\IntroductionGroupPlacer;
use App\Services\Documents\LetterNumber;
use App\Services\Documents\LetterNumberAllocator;
use App\Services\Documents\LetterPdfWriter;
use App\Services\Documents\LetterRenderer;
use App\Services\Documents\PrincipalProfile;
use App\Services\Documents\QrGenerator;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Issues an introduction letter for one group, a series of groups (one parent
 * number with a/b/c sisipan), or a replacement (BR-14, TRD §9.2, AC-21).
 *
 * The whole issuance is one transaction: BR-17 is checked before a number is
 * taken, the group is locked, the number allocated, the PDF rendered and
 * stored, then the letter and its items written. A PDF failure rolls back the
 * number, so no gap is left (M4.1-2).
 */
final class IssueIntroductionLetter
{
    public function __construct(
        private readonly LetterNumberAllocator $numbers,
        private readonly PrincipalProfile $principal,
        private readonly QrGenerator $qr,
        private readonly LetterRenderer $renderer,
        private readonly LetterPdfWriter $pdfs,
        private readonly MarkIntroductionLetterIssued $markIssued,
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
    ) {}

    public function issue(int $groupId, ?int $number, ?string $suffix, User $actor): Letter
    {
        return DB::transaction(function () use ($groupId, $number, $suffix, $actor): Letter {
            $principal = $this->principal->current();
            $group = $this->lockGroup($groupId, true);
            $letterNumber = $this->numbers->next(
                $group->academic_year_id,
                'pengantar',
                $number,
                $suffix ?? '',
            );

            return $this->persist($group, $letterNumber, $principal, $actor, true);
        });
    }

    /**
     * @param  list<int>  $groupIds
     * @return list<Letter>
     */
    public function issueSeries(array $groupIds, ?int $number, User $actor): array
    {
        return DB::transaction(function () use ($groupIds, $number, $actor): array {
            $principal = $this->principal->current();
            $groups = $this->lockGroups($groupIds);

            $numbers = $this->numbers->series(
                $groups[0]->academic_year_id,
                'pengantar',
                $number,
                $this->seriesSuffixes(count($groups)),
            );

            $letters = [];

            foreach ($groups as $index => $group) {
                $letters[] = $this->persist($group, $numbers[$index], $principal, $actor, true);
            }

            return $letters;
        });
    }

    /**
     * BR-14: a replacement gets a new number, the old letter becomes
     * `digantikan`, and the group points at the new letter (AC-21, M4.2-3).
     */
    public function issueReplacing(IntroductionGroup $group, string $reason, User $actor): Letter
    {
        return DB::transaction(function () use ($group, $reason, $actor): Letter {
            $principal = $this->principal->current();
            $locked = $this->lockGroup($group->id, false);

            $old = Letter::query()->whereKey($locked->letter_id)->lockForUpdate()->firstOrFail();

            if ($old->status !== LetterStatus::Berlaku) {
                abort(409, 'Surat ini sudah tidak berlaku dan tidak dapat diterbitkan ulang.');
            }

            $letterNumber = $this->numbers->next($locked->academic_year_id, 'pengantar');

            return $this->persist($locked, $letterNumber, $principal, $actor, false, $old, $reason);
        });
    }

    /**
     * @param  array{name: string, rank_title: string, nip: string, signature_file_id: int, signature_data_uri: string}  $principal
     */
    private function persist(
        IntroductionGroup $group,
        LetterNumber $number,
        array $principal,
        User $actor,
        bool $markApplications,
        ?Letter $replacing = null,
        ?string $reason = null,
    ): Letter {
        $group->load(['companyPeriod.company', 'academicYear']);

        $members = $group->members()
            ->with(['application.student.user', 'application.major'])
            ->orderBy('joined_at')
            ->orderBy('id')
            ->get();

        $this->assertMembers($members, $markApplications);

        $token = Str::random(32);
        $issuedAt = now();

        $pdf = $this->renderer->render('letters.surat-pengantar', [
            'letterNumber' => $number->letterNumber,
            'issuedAt' => $issuedAt,
            'company' => $group->companyPeriod->company,
            'members' => $members,
            'academicYear' => $group->academicYear,
            'principal' => $principal,
            'qrDataUri' => $this->qr->dataUri(url('/verifikasi/'.$token)),
        ]);

        $file = $this->pdfs->write($pdf, $actor);

        $letter = Letter::create([
            'letter_type' => LetterType::Pengantar,
            'number_kind' => 'pengantar',
            'academic_year_id' => $group->academic_year_id,
            'company_period_id' => $group->company_period_id,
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

        foreach ($members as $member) {
            LetterItem::create([
                'letter_id' => $letter->id,
                'application_id' => $member->application_id,
            ]);

            if ($markApplications) {
                $this->markIssued->handle($member->application, $letter);
            }
        }

        $group->forceFill(['letter_id' => $letter->id])->save();

        if ($replacing instanceof Letter) {
            $replacing->forceFill([
                'status' => LetterStatus::Digantikan,
                'status_reason' => $reason,
                'replaced_by_letter_id' => $letter->id,
            ])->save();

            $this->audit->log(
                action: 'letter.introduction.replaced',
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
            action: 'letter.introduction.issued',
            subjectType: Letter::class,
            subjectId: $letter->id,
            new: [
                'letter_number' => $letter->letter_number,
                'sequence_no' => $number->sequenceNo,
                'sequence_suffix' => $number->sequenceSuffix,
                'group_id' => $group->id,
                'members' => $members->count(),
                'replacement' => $replacing instanceof Letter,
            ],
        );

        $this->notify->dispatch(
            'letter.cover_issued',
            $letter,
            [
                NotificationAudience::Student->value => $members
                    ->map(fn (IntroductionGroupMember $member): User => $member->application->student->user),
            ],
            [
                'title' => 'Surat pengantar terbit',
                'body' => "Surat pengantar {$letter->letter_number} sudah dapat diunduh di Dokumen Saya.",
                'url' => url('/dokumen-saya'),
            ],
        );

        return $letter;
    }

    /**
     * @param  Collection<int, IntroductionGroupMember>  $members
     *
     * @throws ValidationException
     */
    private function assertMembers(Collection $members, bool $requirePending): void
    {
        if ($members->isEmpty()) {
            throw ValidationException::withMessages([
                'group_ids' => 'Kelompok ini belum memiliki anggota.',
            ]);
        }

        if ($members->count() > IntroductionGroupPlacer::MAX_MEMBERS) {
            throw ValidationException::withMessages([
                'group_ids' => 'Satu surat pengantar maksimal '.IntroductionGroupPlacer::MAX_MEMBERS.' siswa.',
            ]);
        }

        if (! $requirePending) {
            return;
        }

        foreach ($members as $member) {
            if ($member->application->status !== ApplicationStatus::MenungguSuratPengantar) {
                throw ValidationException::withMessages([
                    'group_ids' => 'Ada siswa pada kelompok ini yang tidak menunggu surat pengantar.',
                ]);
            }
        }
    }

    private function lockGroup(int $groupId, bool $unissued): IntroductionGroup
    {
        $group = IntroductionGroup::query()->lockForUpdate()->findOrFail($groupId);

        $this->assertGroupState($group, $unissued);

        return $group;
    }

    /**
     * @param  list<int>  $groupIds
     * @return list<IntroductionGroup>
     */
    private function lockGroups(array $groupIds): array
    {
        if ($groupIds === []) {
            throw ValidationException::withMessages(['group_ids' => 'Pilih minimal satu kelompok.']);
        }

        if (count($groupIds) > 26) {
            throw ValidationException::withMessages(['group_ids' => 'Rangkaian maksimal 26 kelompok.']);
        }

        // One lock order for every series, so two issuers cannot deadlock.
        $groups = IntroductionGroup::query()
            ->whereKey($groupIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($groups->count() !== count($groupIds)) {
            throw ValidationException::withMessages(['group_ids' => 'Kelompok surat tidak ditemukan.']);
        }

        $ordered = [];

        foreach ($groupIds as $id) {
            $group = $groups->get($id);

            if (! $group instanceof IntroductionGroup) {
                throw ValidationException::withMessages(['group_ids' => 'Kelompok surat tidak ditemukan.']);
            }

            $this->assertGroupState($group, true);
            $ordered[] = $group;
        }

        $year = $ordered[0]->academic_year_id;

        foreach ($ordered as $group) {
            if ($group->academic_year_id !== $year) {
                throw ValidationException::withMessages([
                    'group_ids' => 'Rangkaian surat harus berada pada tahun ajaran yang sama.',
                ]);
            }
        }

        return $ordered;
    }

    private function assertGroupState(IntroductionGroup $group, bool $unissued): void
    {
        if ($unissued && $group->letter_id !== null) {
            abort(409, 'Kelompok ini sudah memiliki surat pengantar.');
        }

        if (! $unissued && $group->letter_id === null) {
            abort(409, 'Kelompok ini belum memiliki surat pengantar.');
        }
    }

    /**
     * @return list<string>
     */
    private function seriesSuffixes(int $count): array
    {
        return array_slice(range('a', 'z'), 0, $count);
    }
}
