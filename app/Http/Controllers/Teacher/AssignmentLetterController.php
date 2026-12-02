<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\LetterType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Letter\SupervisorLetterResource;
use App\Http\Resources\Letter\VisitationLetterResource;
use App\Models\Letter;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Teacher Surat Tugas (M5.2, M5.4): the teacher's own assignment letters and
 * visitation letters, split for the Pembimbing and Visitasi tabs.
 */
class AssignmentLetterController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $letters = Letter::query()
            ->where('supervisor_user_id', $user->id)
            ->where('letter_type', LetterType::TugasPembimbing->value)
            ->with([
                'companyPeriod.company',
                'supervisorUser',
                'items.application.student.user',
                'items.application.classroom',
            ])
            ->latest('id')
            ->get();

        $visitations = Letter::query()
            ->where('supervisor_user_id', $user->id)
            ->where('letter_type', LetterType::TugasVisitasi->value)
            ->with([
                'companyPeriod.company',
                'supervisorUser',
                'documents.file',
                'items.application.student.user',
                'items.application.classroom',
            ])
            ->latest('id')
            ->get();

        return Inertia::render('guru/surat-tugas/index', [
            'tab' => (string) $request->query('tab', 'pembimbing'),
            'letters' => SupervisorLetterResource::collection($letters)->resolve($request),
            'visitations' => VisitationLetterResource::collection($visitations)->resolve($request),
        ]);
    }
}
