<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * Reset the local database to the presentation world in one step: fresh schema,
 * the base roles/permissions plus a Hubin (BaseSeeder needs a creator for the
 * assessment templates), then the presentation profile. Refuses production.
 */
class SeedPresentation extends Command
{
    protected $signature = 'app:seed-presentation {--force : Lewati konfirmasi}';

    protected $description = 'Segarkan database lokal lalu isi data presentasi (PPLG)';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Perintah ini tidak boleh dijalankan di produksi.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Semua data pada database akan dihapus. Lanjutkan?')) {
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        $steps = [
            ['migrate:fresh', ['--database' => 'migrate', '--force' => true]],
            ['db:seed', ['--class' => 'Database\\Seeders\\Base\\RoleSeeder', '--force' => true]],
            ['db:seed', ['--class' => 'Database\\Seeders\\Base\\PermissionSeeder', '--force' => true]],
            ['app:create-hubin', [
                'email' => 'hubin@'.User::SCHOOL_EMAIL_DOMAIN,
                '--name' => 'Retno Wulandari, S.Pd.',
            ]],
            ['db:seed', ['--class' => 'Database\\Seeders\\BaseSeeder', '--force' => true]],
            ['db:seed', ['--class' => 'Database\\Seeders\\Demo\\DemoSeeder', '--force' => true]],
        ];

        foreach ($steps as [$command, $parameters]) {
            $this->line("→ {$command}");

            if (Artisan::call($command, $parameters) !== self::SUCCESS) {
                $this->error("Gagal menjalankan {$command}.");
                $this->output->writeln(trim(Artisan::output()));

                return self::FAILURE;
            }

            $output = trim(Artisan::output());

            if ($output !== '') {
                $this->output->writeln($output);
            }
        }

        $this->newLine();
        $this->info('Data presentasi siap. Akun demo (password: password):');

        foreach ($this->accounts() as $account) {
            $this->line('  '.$account);
        }

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function accounts(): array
    {
        $domain = User::SCHOOL_EMAIL_DOMAIN;

        return [
            'Hubin            hubin@'.$domain,
            'Kepala Sekolah   kepsek@'.$domain,
            'Kaprog PPLG      kaprog@'.$domain,
            'Wali Kelas       walas@'.$domain,
            'Guru Pembimbing  guru@'.$domain.' / guru.kedua@'.$domain,
            'Siswa            <nama-siswa>@'.$domain.' (mis. nadia-pramesti@'.$domain.')',
        ];
    }
}
