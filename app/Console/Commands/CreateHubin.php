<?php

namespace App\Console\Commands;

use App\Actions\Auth\SendActivationLink;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Create the first Hubin account without a password and send the 24-hour
 * set-password link (BR-52). The audit row has a null actor, the schema's
 * marker for actions run from the console (TRD §19.2).
 */
class CreateHubin extends Command
{
    protected $signature = 'app:create-hubin
                            {email : Email sekolah, mis. hubin@smkn1kotabekasi.sch.id}
                            {--name= : Nama tampilan}';

    protected $description = 'Buat akun Hubin pertama tanpa password dan kirim tautan atur password';

    public function handle(SendActivationLink $sendActivationLink): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (! Str::endsWith($email, '@'.User::SCHOOL_EMAIL_DOMAIN)) {
            $this->error('Email harus memakai domain @'.User::SCHOOL_EMAIL_DOMAIN.'.');

            return self::FAILURE;
        }

        if (User::query()->where('email_normalized', $email)->exists()) {
            $this->error('Akun dengan email tersebut sudah ada.');

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: Str::headline(Str::before($email, '@')));

        $user = DB::transaction(function () use ($email, $name): User {
            $user = User::create([
                'name' => $name,
                'email' => $email,
            ]);

            $user->syncRoles([Role::Hubin->value]);

            AuditLog::create([
                'actor_user_id' => null,
                'active_role' => null,
                'action' => 'user.create',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'old_values' => null,
                'new_values' => [
                    'email' => $email,
                    'roles' => [Role::Hubin->value],
                ],
                'reason' => 'Akun Hubin pertama dibuat lewat artisan.',
                'ip_address' => null,
                'user_agent' => 'console',
            ]);

            return $user;
        });

        $sendActivationLink($user);

        $this->info("Akun Hubin {$email} dibuat. Tautan atur password berlaku 24 jam.");

        return self::SUCCESS;
    }
}
