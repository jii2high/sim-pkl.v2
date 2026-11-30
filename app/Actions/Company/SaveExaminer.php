<?php

namespace App\Actions\Company;

use App\Models\ExternalPerson;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates an external examiner (BR-75): only identity and contact,
 * no company link. An examiner is selectable for a defense schedule once the
 * row exists.
 */
final class SaveExaminer
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{
     *     full_name: string, email: string, organization?: string|null, phone?: string|null
     * }  $data
     */
    public function handle(array $data, ?ExternalPerson $person = null): ExternalPerson
    {
        $email = Str::lower(trim((string) $data['email']));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw ValidationException::withMessages([
                'email' => 'Email penguji wajib diisi dan valid.',
            ]);
        }

        return DB::transaction(function () use ($data, $person, $email): ExternalPerson {
            $old = $person?->only(['full_name', 'email', 'organization']);

            $person ??= new ExternalPerson;

            $person->fill([
                'full_name' => trim((string) $data['full_name']),
                'organization' => $data['organization'] ?? null,
                'email' => $email,
                'phone' => $data['phone'] ?? null,
                'is_active' => true,
            ])->save();

            $this->audit->log(
                action: $old === null ? 'company.examiner.create' : 'company.examiner.update',
                subjectType: ExternalPerson::class,
                subjectId: $person->id,
                old: $old,
                new: $person->only(['full_name', 'email', 'organization']),
            );

            return $person;
        });
    }
}
