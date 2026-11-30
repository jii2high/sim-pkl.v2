<?php

use App\Enums\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function (): void {
    foreach (Role::cases() as $role) {
        SpatieRole::findOrCreate($role->value, 'web');
    }
});

/**
 * @param  list<array{0: string, 1: string, 2: string}>  $rows
 * @return list<array{title: string, href: string, icon: string}>
 */
function navItems(array $rows): array
{
    return array_map(
        fn (array $row): array => [
            'title' => $row[0],
            'href' => $row[1],
            'icon' => $row[2],
        ],
        $rows,
    );
}

it('M1.6-3: shares the DESIGN menu and bottom bar per role', function (
    string $role,
    array $items,
    array $bottom,
) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->withSession(['active_role' => $role])
        ->get(route('beranda'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation.items', $items)
            ->where('navigation.bottom', $bottom)
        );
})->with([
    'siswa' => [
        Role::Siswa->value,
        navItems([
            ['Beranda', '/beranda', 'home'],
            ['Pengajuan', '/pengajuan', 'file-text'],
            ['Dokumen Saya', '/dokumen-saya', 'folder-open'],
            ['Bimbingan', '/bimbingan', 'messages-square'],
            ['Laporan', '/laporan', 'clipboard-check'],
            ['Sidang', '/sidang', 'calendar-days'],
            ['Nilai', '/nilai', 'award'],
        ]),
        navItems([
            ['Beranda', '/beranda', 'home'],
            ['Pengajuan', '/pengajuan', 'file-text'],
            ['Bimbingan', '/bimbingan', 'messages-square'],
            ['Laporan', '/laporan', 'clipboard-check'],
        ]),
    ],
    'wali kelas' => [
        Role::WaliKelas->value,
        navItems([
            ['Dashboard', '/beranda', 'layout-dashboard'],
            ['Gate TTD', '/gate-ttd', 'pen-line'],
            ['Monitoring', '/monitoring', 'users'],
        ]),
        [],
    ],
    'guru pembimbing' => [
        Role::GuruPembimbing->value,
        navItems([
            ['Dashboard', '/beranda', 'layout-dashboard'],
            ['Bimbingan', '/bimbingan', 'messages-square'],
            ['Surat Tugas', '/surat-tugas', 'file-check-2'],
            ['Penilaian', '/penilaian', 'award'],
        ]),
        [],
    ],
    'kaprog' => [
        Role::Kaprog->value,
        navItems([
            ['Dashboard', '/beranda', 'layout-dashboard'],
            ['Pengajuan', '/pengajuan', 'file-text'],
            ['Plotting', '/plotting', 'network'],
            ['Surat Tugas', '/surat-tugas', 'file-check-2'],
            ['Laporan', '/laporan', 'clipboard-check'],
            ['Sidang', '/sidang', 'calendar-days'],
            ['Penilaian', '/penilaian', 'award'],
        ]),
        [],
    ],
    'hubin' => [
        Role::Hubin->value,
        navItems([
            ['Dashboard', '/beranda', 'layout-dashboard'],
            ['Master Data', '/master-data', 'building-2'],
            ['Akun', '/akun', 'users'],
            ['Tahun Ajaran', '/tahun-ajaran', 'graduation-cap'],
            ['Persuratan', '/persuratan', 'file-text'],
            ['Tindak Lanjut', '/tindak-lanjut', 'shield-check'],
            ['FAQ', '/kelola-faq', 'messages-square'],
            ['Laporan', '/laporan', 'clipboard-check'],
            ['Pengaturan', '/pengaturan', 'settings'],
        ]),
        [],
    ],
    'kepala sekolah' => [
        Role::KepalaSekolah->value,
        navItems([
            ['Dashboard', '/beranda', 'layout-dashboard'],
            ['TTD', '/ttd', 'pen-line'],
            ['Riwayat', '/riwayat', 'file-check-2'],
        ]),
        [],
    ],
]);

it('M1.6-3: guests receive no role menu', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation.items', [])
            ->where('navigation.bottom', [])
        );
});
