<?php

namespace App\Http\Controllers\Teacher;

use App\Actions\Supervision\UploadVisitationDocument;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervision\UploadVisitationDocumentRequest;
use App\Models\Letter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;

/**
 * The issuing teacher uploads a visitation photo (M5.4). The Action enforces
 * ownership, `berlaku`, and the read-time expiry check.
 */
class VisitationDocumentController extends Controller
{
    public function store(
        UploadVisitationDocumentRequest $request,
        Letter $letter,
        UploadVisitationDocument $upload,
    ): RedirectResponse {
        /** @var UploadedFile $image */
        $image = $request->file('image');

        $upload->handle($letter, $image);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Dokumentasi visitasi diunggah.',
        ]);

        return back();
    }
}
