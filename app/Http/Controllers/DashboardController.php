<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the empty dashboard frame of the session's active role. Task 8.3
 * replaces the bodies; the six pages exist now so menus and routes line up.
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        $page = match ($role) {
            Role::Siswa => 'siswa',
            Role::WaliKelas => 'wali-kelas',
            Role::GuruPembimbing => 'guru-pembimbing',
            Role::Kaprog => 'kaprog',
            Role::Hubin => 'hubin',
            Role::KepalaSekolah => 'kepala-sekolah',
        };

        return Inertia::render('dashboard/'.$page);
    }
}
