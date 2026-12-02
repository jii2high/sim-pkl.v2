<?php

namespace App\Actions\Application;

use App\Models\Application;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-18: the Kaprog adjusts a student's PKL dates after acceptance. Accept
 * copies them from the academic year first; this action edits them later.
 */
final class SetPklDates
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Application $application, string $startDate, string $endDate): Application
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();

        if ($start->gt($end)) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            ]);
        }

        return DB::transaction(function () use ($application, $start, $end): Application {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);
            $old = [
                'start_date' => $locked->start_date?->toDateString(),
                'end_date' => $locked->end_date?->toDateString(),
            ];

            $locked->forceFill([
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ])->save();

            $this->audit->log(
                action: 'application.pkl_dates_updated',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: $old,
                new: [
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                ],
            );

            return $locked;
        }, 3);
    }
}
