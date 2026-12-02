<?php

namespace App\Http\Controllers\Hubin;

use App\Actions\Report\FallbackSign;
use App\Enums\ApprovalStep;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;

/**
 * BR-29, AC-31: Hubin marks an external step valid with a mandatory reason and
 * wet-signature proof. The step is attributed to the resolved signer.
 */
class FallbackController extends Controller
{
    public function store(Request $request, Report $report, FallbackSign $fallback): RedirectResponse
    {
        abort_unless(Role::tryFrom((string) session('active_role')) === Role::Hubin, 403);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5'],
            'proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $step = $report->current_step;

        abort_if(! $step instanceof ApprovalStep, 409);

        /** @var UploadedFile $proof */
        $proof = $request->file('proof');

        $fallback->handle($report, $step->value, (string) $data['reason'], $proof);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Langkah ditandai sah dengan TTD basah atas nama penanda tangan.',
        ]);

        return back();
    }
}
