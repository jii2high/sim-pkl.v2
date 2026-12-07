<?php

namespace Database\Seeders\Demo;

use App\Enums\Role;
use Database\Seeders\Concerns\CreatesKaprogAccounts;
use Database\Seeders\Demo\Concerns\SeedsPresentation;
use Database\Seeders\OrderedSeeder;

/**
 * Presentation accounts: one account per role with realistic Indonesian names.
 * Kaprog is the PPLG one (`kaprog@…`) the docs and captures use.
 */
class PresentationAccountSeeder extends OrderedSeeder
{
    use CreatesKaprogAccounts;
    use SeedsPresentation;

    public int $priority = 100;

    public function run(): void
    {
        $year = $this->presentationYear();
        $major = $this->pplg();

        $this->staff($this->demoEmail('hubin'), 'Retno Wulandari, S.Pd.', Role::Hubin);

        $principal = $this->staff($this->demoEmail('kepsek'), 'Drs. H. Ahmad Fauzi, M.Pd.', Role::KepalaSekolah);
        $this->staffProfile($principal, '196805121994031005', 'Pembina Tk. I, IV/b');

        $kaprog = $this->kaprogFor($major, $year);
        $kaprog->forceFill(['name' => 'Dedi Kurniawan, S.Kom.'])->save();

        $this->staff($this->demoEmail('walas'), 'Siti Aminah, S.Kom.', Role::WaliKelas);

        $guru = $this->staff($this->demoEmail('guru'), 'Sri Handayani, S.T.', Role::GuruPembimbing);
        $this->staffProfile($guru, '198203142008012004', 'Penata Muda Tk. I, III/b');
        $this->assign($guru, $year, $major, null, 'guru');

        $guruDua = $this->staff($this->demoEmail('guru.kedua'), 'Agus Setiawan, S.Kom.', Role::GuruPembimbing);
        $this->staffProfile($guruDua, '198711052011011003', 'Penata Muda, III/a');
        $this->assign($guruDua, $year, $major, null, 'guru');
    }
}
