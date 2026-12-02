<?php

namespace App\Http\Controllers\Student;

use App\Enums\LetterType;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\Letter\StudentDocumentResource;
use App\Models\Letter;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dokumen Saya (BR-79, DESIGN -> Siswa). Reads issued letters for the signed-in
 * student only; the download route applies LetterPolicy again.
 *
 * Lembar pengesahan joins from `reports` when task 6.2 issues it, and surat
 * keterangan rows appear once task 8.1 writes them. Only `letters` exist now,
 * so the query reads nothing speculative.
 */
class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless(Role::tryFrom((string) session('active_role')) === Role::Siswa, 403);

        $studentId = Student::query()->where('user_id', $request->user()->id)->value('id');

        abort_if($studentId === null, 403);

        $letters = Letter::query()
            ->whereIn('letter_type', [LetterType::Pengantar->value, LetterType::Keterangan->value])
            ->whereHas('items.application', fn (Builder $query): Builder => $query->where('student_id', $studentId))
            ->with('replacedByLetter')
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('student/documents/index', [
            'letters' => StudentDocumentResource::collection($letters),
        ]);
    }
}
