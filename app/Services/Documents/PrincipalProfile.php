<?php

namespace App\Services\Documents;

use App\Enums\Role;
use App\Models\File;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Resolves the Kepala Sekolah header printed on every letter (BR-17, BR-14).
 * Name comes from the user account, pangkat/NIP from `staff_profiles`, and the
 * signature scan from `settings.principal_scan_file_id`. A missing piece is a
 * 422 with a direction, never a letter without a signature.
 */
final class PrincipalProfile
{
    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * @return array{name: string, rank_title: string, nip: string, signature_file_id: int, signature_data_uri: string}
     *
     * @throws ValidationException
     */
    public function current(): array
    {
        $principal = User::query()->role(Role::KepalaSekolah->value)->first();

        if (! $principal instanceof User) {
            throw ValidationException::withMessages([
                'principal' => 'Akun Kepala Sekolah belum ada. Tetapkan akun berperan Kepala Sekolah sebelum menerbitkan surat.',
            ]);
        }

        $profile = $principal->staffProfile;

        if (! $profile instanceof StaffProfile || blank($profile->nip) || blank($profile->rank_title)) {
            throw ValidationException::withMessages([
                'principal' => 'NIP dan pangkat Kepala Sekolah belum diisi pada profil staf.',
            ]);
        }

        $file = $this->signatureFile();

        return [
            'name' => $principal->name,
            'rank_title' => (string) $profile->rank_title,
            'nip' => (string) $profile->nip,
            'signature_file_id' => $file->id,
            'signature_data_uri' => 'data:'.$file->mime_type.';base64,'.base64_encode(
                (string) Storage::disk($file->disk)->get($file->path),
            ),
        ];
    }

    /**
     * @throws ValidationException
     */
    private function signatureFile(): File
    {
        $id = $this->settings->get('principal_scan_file_id');

        $file = is_int($id) || (is_string($id) && ctype_digit($id))
            ? File::query()->find((int) $id)
            : null;

        if (! $file instanceof File || ! Storage::disk($file->disk)->exists($file->path)) {
            throw ValidationException::withMessages([
                'principal_scan_file_id' => 'Scan tanda tangan Kepala Sekolah belum diunggah. Unggah di Pengaturan sebelum menerbitkan surat.',
            ]);
        }

        return $file;
    }
}
