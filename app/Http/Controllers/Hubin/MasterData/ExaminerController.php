<?php

namespace App\Http\Controllers\Hubin\MasterData;

use App\Actions\Company\SaveExaminer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Company\SaveExaminerRequest;
use App\Models\ExternalPerson;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Master Data tab Penguji (BR-75). An examiner is an external person with no
 * company contact; the defense schedule picks from these rows later.
 */
class ExaminerController extends Controller
{
    public function store(SaveExaminerRequest $request, SaveExaminer $saveExaminer): RedirectResponse
    {
        $data = $request->validated();

        $saveExaminer->handle([
            'full_name' => (string) $data['full_name'],
            'email' => (string) $data['email'],
            'organization' => isset($data['organization']) ? (string) $data['organization'] : null,
            'phone' => isset($data['phone']) ? (string) $data['phone'] : null,
        ]);

        return $this->saved('Penguji disimpan.');
    }

    public function update(
        SaveExaminerRequest $request,
        SaveExaminer $saveExaminer,
        ExternalPerson $examiner,
    ): RedirectResponse {
        $data = $request->validated();

        $saveExaminer->handle([
            'full_name' => (string) $data['full_name'],
            'email' => (string) $data['email'],
            'organization' => isset($data['organization']) ? (string) $data['organization'] : null,
            'phone' => isset($data['phone']) ? (string) $data['phone'] : null,
        ], $examiner);

        return $this->saved('Data penguji diperbarui.');
    }

    private function saved(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
