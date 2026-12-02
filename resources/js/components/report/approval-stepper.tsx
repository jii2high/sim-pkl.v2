import { Check, Clock, X } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { ReportApproval, ReportApprovalStatus } from '@/types/report';

const STEPS: { step_no: number; label: string }[] = [
    { step_no: 1, label: 'Guru Pembimbing' },
    { step_no: 2, label: 'Kepala Program' },
    { step_no: 3, label: 'Pembimbing Industri' },
    { step_no: 4, label: 'Kepala Industri' },
    { step_no: 5, label: 'Kepala Sekolah' },
];

const STATUS_STYLE: Record<ReportApprovalStatus, string> = {
    approved: 'border-primary bg-primary text-primary-foreground',
    rejected: 'border-destructive bg-destructive text-white',
    waiting: 'border-border bg-muted text-muted-foreground',
};

function StepIcon({ status }: { status: ReportApprovalStatus }) {
    if (status === 'approved') {
        return <Check className="size-4" aria-hidden />;
    }

    if (status === 'rejected') {
        return <X className="size-4" aria-hidden />;
    }

    return <Clock className="size-4" aria-hidden />;
}

/**
 * The five-signature chain (DESIGN -> Stepper 5-TTD). Each step shows its state
 * and, once signed, who signed which version.
 */
export function ApprovalStepper({
    approvals,
}: {
    approvals: ReportApproval[];
}) {
    const byStep = new Map(approvals.map((row) => [row.step_no, row]));

    return (
        <ol className="space-y-3">
            {STEPS.map((step) => {
                const row = byStep.get(step.step_no);
                const status: ReportApprovalStatus = row?.status ?? 'waiting';

                return (
                    <li key={step.step_no} className="flex gap-3">
                        <span
                            className={cn(
                                'mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-full border',
                                STATUS_STYLE[status],
                            )}
                            aria-hidden
                        >
                            <StepIcon status={status} />
                        </span>

                        <div className="min-w-0 space-y-0.5">
                            <p className="text-label-lg">{step.label}</p>
                            <p className="text-body-sm text-muted-foreground">
                                {status === 'approved' &&
                                    `${row?.signer ?? 'Penanda tangan'} · v${row?.signed_version_no ?? '-'}`}
                                {status === 'rejected' &&
                                    (row?.note ??
                                        'Ditolak, menunggu revisi siswa.')}
                                {status === 'waiting' &&
                                    'Menunggu tanda tangan.'}
                            </p>
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}
