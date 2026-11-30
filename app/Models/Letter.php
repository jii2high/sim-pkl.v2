<?php

namespace App\Models;

use App\Enums\LetterStatus;
use App\Enums\LetterType;
use Database\Factories\LetterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property LetterType $letter_type
 * @property string $number_kind
 * @property int $academic_year_id
 * @property int|null $company_period_id
 * @property int|null $supervisor_user_id
 * @property int $sequence_no
 * @property string $sequence_suffix
 * @property string $letter_number
 * @property string $verification_token_hash
 * @property LetterStatus $status
 * @property string|null $status_reason
 * @property int|null $replaced_by_letter_id
 * @property Carbon|null $valid_from
 * @property Carbon|null $valid_until
 * @property int $pdf_file_id
 * @property int $principal_signature_file_id
 * @property Carbon $issued_at
 * @property int $issued_by
 * @property string|null $active_supervision_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['letter_type', 'number_kind', 'academic_year_id', 'company_period_id', 'supervisor_user_id', 'sequence_no', 'sequence_suffix', 'letter_number', 'verification_token_hash', 'status', 'status_reason', 'replaced_by_letter_id', 'valid_from', 'valid_until', 'pdf_file_id', 'principal_signature_file_id', 'issued_at', 'issued_by'])]
class Letter extends Model
{
    /** @use HasFactory<LetterFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'letter_type' => LetterType::class,
            'status' => LetterStatus::class,
            'sequence_no' => 'integer',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
            'issued_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<CompanyPeriod, $this>
     */
    public function companyPeriod(): BelongsTo
    {
        return $this->belongsTo(CompanyPeriod::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function supervisorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_user_id');
    }

    /**
     * @return BelongsTo<File, $this>
     */
    public function pdfFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'pdf_file_id');
    }

    /**
     * @return BelongsTo<File, $this>
     */
    public function principalSignatureFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'principal_signature_file_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * @return BelongsTo<Letter, $this>
     */
    public function replacedByLetter(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'replaced_by_letter_id');
    }

    /**
     * @return HasMany<Letter, $this>
     */
    public function replacedLetters(): HasMany
    {
        return $this->hasMany(Letter::class, 'replaced_by_letter_id');
    }

    /**
     * @return HasMany<LetterItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LetterItem::class);
    }

    /**
     * @return HasMany<LetterDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(LetterDocument::class);
    }

    /**
     * @return HasMany<IntroductionGroup, $this>
     */
    public function introductionGroups(): HasMany
    {
        return $this->hasMany(IntroductionGroup::class);
    }
}
