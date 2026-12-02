<?php

namespace App\Http\Controllers\Documents;

use App\Actions\Report\GenerateApprovalSheet;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Generates (once) and serves the lembar pengesahan (M6.2, BR-27, AC-30). The
 * download redirects to the file policy-guarded stream so the file never
 * bypasses `FilePolicy`.
 */
class ApprovalSheetController extends Controller
{
    public function __invoke(
        Request $request,
        int $report,
        GenerateApprovalSheet $generate,
    ): RedirectResponse {
        $role = Role::tryFrom((string) session('active_role'));

        abort_if($role === null, 403);

        /** @var User $user */
        $user = $request->user();

        $model = (new VisibleTo($user, $role))->reports()
            ->whereKey($report)
            ->firstOrFail();

        $file = $generate->handle($model);

        return redirect()->route('files.show', ['file' => $file->uuid]);
    }
}
