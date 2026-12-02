<?php

namespace App\Actions\Report;

use App\Models\Report;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * BR-30, AC-29, AC-54: bulk signing runs one ApproveStep (its own transaction)
 * per report, so one ineligible report never discards the others. The password
 * is checked inside each step, so a missing confirmation signs nothing.
 */
final class BulkApprove
{
    public function __construct(private readonly ApproveStep $approve) {}

    /**
     * @param  list<int>  $reportIds
     * @return list<array{report_id: int, label: string, success: bool, reason: string|null}>
     */
    public function handle(array $reportIds, int $step, string $currentPassword): array
    {
        $results = [];

        foreach ($reportIds as $id) {
            $report = Report::query()
                ->with('application.student.user')
                ->find($id);

            if (! $report instanceof Report) {
                $results[] = [
                    'report_id' => $id,
                    'label' => "Laporan #{$id}",
                    'success' => false,
                    'reason' => 'Laporan tidak ditemukan.',
                ];

                continue;
            }

            $label = $report->application->student->user->name;

            try {
                $this->approve->handle($report, $step, $currentPassword);

                $results[] = [
                    'report_id' => $id,
                    'label' => $label,
                    'success' => true,
                    'reason' => null,
                ];
            } catch (HttpException|ValidationException $exception) {
                $results[] = [
                    'report_id' => $id,
                    'label' => $label,
                    'success' => false,
                    'reason' => $this->reason($exception),
                ];
            }
        }

        return $results;
    }

    private function reason(HttpException|ValidationException $exception): string
    {
        if ($exception instanceof ValidationException) {
            return (string) collect($exception->errors())->flatten()->first();
        }

        return $exception->getMessage();
    }
}
