<?php

namespace App\Actions\Report;

use App\Actions\External\ExternalSignerResolver;
use App\Enums\ApprovalStep;
use App\Models\ExternalPerson;
use App\Models\Report;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * BR-70, AC-52: external bulk signing over the reports the signer's link
 * covers. Each report runs ApproveExternalStep in its own transaction.
 */
final class BulkApproveExternal
{
    public function __construct(
        private readonly ApproveExternalStep $approve,
        private readonly ExternalSignerResolver $resolver,
    ) {}

    /**
     * @param  list<int>  $reportIds
     * @return list<array{report_id: int, label: string, success: bool, reason: string|null}>
     */
    public function handle(ExternalPerson $person, array $reportIds): array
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
            $step = $report->current_step;

            if (! $step instanceof ApprovalStep
                || $this->resolver->forApplication($report->application, $step)?->id !== $person->id) {
                $results[] = [
                    'report_id' => $id,
                    'label' => $label,
                    'success' => false,
                    'reason' => 'Laporan bukan antrean tanda tangan Anda.',
                ];

                continue;
            }

            try {
                $this->approve->handle($report, $step->value, $person);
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
                    'reason' => $exception instanceof ValidationException
                        ? (string) collect($exception->errors())->flatten()->first()
                        : $exception->getMessage(),
                ];
            }
        }

        return $results;
    }
}
