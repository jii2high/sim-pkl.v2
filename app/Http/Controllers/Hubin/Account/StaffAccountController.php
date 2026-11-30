<?php

namespace App\Http\Controllers\Hubin\Account;

use App\Actions\Account\CreateUser;
use App\Actions\Account\DeactivateUser;
use App\Actions\Account\SendAccountInvitation;
use App\Actions\Account\UpdateUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\SaveStaffRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Staff identity, rank, and account roles (K3). Assignment scopes are managed
 * on the Master Data screen, not here.
 */
class StaffAccountController extends Controller
{
    public function store(SaveStaffRequest $request, CreateUser $createUser): RedirectResponse
    {
        $createUser->handle($this->payload($request->validated()));

        return $this->saved('Akun staf dibuat. Undangan aktivasi siap dikirim.');
    }

    public function update(
        SaveStaffRequest $request,
        User $staff,
        UpdateUser $updateUser,
    ): RedirectResponse {
        $updateUser->handle($staff, $this->payload($request->validated()));

        return $this->saved('Data staf diperbarui.');
    }

    public function status(Request $request, User $staff, DeactivateUser $deactivate): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $active = (bool) $data['is_active'];
        $deactivate->handle($staff, $active);

        return $this->saved($active ? 'Akun staf diaktifkan.' : 'Akun staf dinonaktifkan.');
    }

    public function invite(User $staff, SendAccountInvitation $send): RedirectResponse
    {
        $sent = $send->handle($staff);

        return $this->saved(
            $sent
                ? 'Undangan aktivasi dikirim ke '.$staff->email.'.'
                : 'Akun sudah aktif; gunakan lupa password.',
            $sent ? 'success' : 'info',
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     kind: 'staff', name: string, email: string,
     *     nip: string|null, rank_title: string|null, roles: list<string>
     * }
     */
    private function payload(array $data): array
    {
        /** @var list<string> $roles */
        $roles = array_values(array_map(
            static fn (mixed $role): string => (string) $role,
            (array) ($data['roles'] ?? []),
        ));

        return [
            'kind' => 'staff',
            'name' => (string) $data['name'],
            'email' => (string) $data['email'],
            'nip' => isset($data['nip']) ? (string) $data['nip'] : null,
            'rank_title' => isset($data['rank_title']) ? (string) $data['rank_title'] : null,
            'roles' => $roles,
        ];
    }

    private function saved(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
