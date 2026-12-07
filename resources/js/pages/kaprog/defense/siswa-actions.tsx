import { Link, router, useForm } from '@inertiajs/react';
import {
    CalendarClock,
    CalendarPlus,
    CheckCircle2,
    KeyRound,
    Printer,
    RefreshCw,
    Send,
    UserX,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { RowActions } from '@/components/row-actions';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { print } from '@/routes/assessment-form';
import { finalize, release, unlock } from '@/routes/grades';
import type {
    DefensePoolRow,
    DefenseScheduleRow,
    ExaminerOption,
} from '@/types/defense';
import type { GradeRow, UnlockableSubmission } from '@/types/grade';
import { DefenseFormDialog } from './defense-form';

export type SidangStudentRow = {
    id: number;
    applicationId: number;
    name: string;
    classroom: string | null;
    grade: GradeRow | null;
    pool: DefensePoolRow | null;
    schedule: DefenseScheduleRow | null;
};

type DialogKind =
    | 'schedule'
    | 'shift'
    | 'absent'
    | 'retake'
    | 'release'
    | 'unlock'
    | null;

function ReleaseDialog({
    row,
    open,
    onOpenChange,
}: {
    row: SidangStudentRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const [processing, setProcessing] = useState(false);

    const submit = (): void => {
        setProcessing(true);
        router.post(
            release.url(),
            { application_id: row.applicationId },
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
                onSuccess: () => onOpenChange(false),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Rilis nilai {row.name}?</DialogTitle>
                    <DialogDescription>
                        Nilai akhir {row.grade?.final_score ?? '-'} akan
                        terlihat oleh siswa dan tidak dapat ditarik kembali.
                        Pastikan sudah final.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        onClick={submit}
                        disabled={processing}
                    >
                        {processing && <Spinner />} Rilis nilai
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function UnlockDialog({
    target,
    open,
    onOpenChange,
}: {
    target: UnlockableSubmission;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const form = useForm({ unlock_reason: '' });

    const submit = (): void => {
        form.post(unlock.url({ submission: target.submission_id }), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onOpenChange(false);
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Buka kunci nilai sidang?</DialogTitle>
                    <DialogDescription>
                        Nilai {target.examiner ?? 'penguji'} dibuka dan tautan
                        penguji diterbitkan ulang. Nilai lama tetap berlaku
                        sampai penguji submit ulang.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <label className="text-label-lg" htmlFor="unlock-reason">
                        Alasan buka kunci
                    </label>
                    <Textarea
                        id="unlock-reason"
                        value={form.data.unlock_reason}
                        onChange={(event) =>
                            form.setData('unlock_reason', event.target.value)
                        }
                        placeholder="Minimal 10 karakter."
                    />
                    <InputError message={form.errors.unlock_reason} />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        onClick={submit}
                        disabled={
                            form.processing ||
                            form.data.unlock_reason.trim().length < 10
                        }
                    >
                        {form.processing && <Spinner />} Buka kunci
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

export function SidangStudentActions({
    row,
    examiners,
}: {
    row: SidangStudentRow;
    examiners: ExaminerOption[];
}) {
    const [dialog, setDialog] = useState<DialogKind>(null);
    const [unlockTarget, setUnlockTarget] =
        useState<UnlockableSubmission | null>(null);

    const schedule = row.schedule;
    const grade = row.grade;
    const canSchedule =
        row.pool?.can_schedule === true &&
        (schedule === null || schedule.status === 'cancelled');

    const hasActions =
        canSchedule ||
        schedule !== null ||
        (grade !== null &&
            (grade.can_finalize ||
                grade.final_score !== null ||
                grade.unlockable.length > 0 ||
                grade.components.length > 0));

    if (!hasActions) {
        return <span className="text-muted-foreground">—</span>;
    }

    const finalizeNow = (): void => {
        router.post(
            finalize.url({ application: row.applicationId }),
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <RowActions label={`Aksi sidang ${row.name}`}>
                {canSchedule && (
                    <DropdownMenuItem onSelect={() => setDialog('schedule')}>
                        <CalendarPlus aria-hidden /> Jadwalkan
                    </DropdownMenuItem>
                )}

                {schedule?.status === 'scheduled' && (
                    <>
                        <DropdownMenuItem onSelect={() => setDialog('shift')}>
                            <CalendarClock aria-hidden /> Geser jadwal
                        </DropdownMenuItem>
                        <DropdownMenuItem onSelect={() => setDialog('absent')}>
                            <UserX aria-hidden /> Tandai tidak hadir
                        </DropdownMenuItem>
                    </>
                )}

                {schedule?.status === 'completed' && (
                    <DropdownMenuItem onSelect={() => setDialog('retake')}>
                        <RefreshCw aria-hidden /> Sidang ulang
                    </DropdownMenuItem>
                )}

                {schedule !== null && (
                    <DropdownMenuItem asChild>
                        <Link href={`/sidang/sesi/${schedule.id}`}>
                            <CalendarClock aria-hidden /> Lihat sesi
                        </Link>
                    </DropdownMenuItem>
                )}

                {grade !== null && (
                    <>
                        <DropdownMenuSeparator />
                        {grade.can_finalize && grade.final_score === null && (
                            <DropdownMenuItem onSelect={finalizeNow}>
                                <CheckCircle2 aria-hidden /> Finalkan nilai
                            </DropdownMenuItem>
                        )}
                        {grade.final_score !== null &&
                            grade.released_at === null && (
                                <DropdownMenuItem
                                    onSelect={() => setDialog('release')}
                                >
                                    <Send aria-hidden /> Rilis nilai
                                </DropdownMenuItem>
                            )}
                        {grade.unlockable.map((submission) => (
                            <DropdownMenuItem
                                key={submission.submission_id}
                                onSelect={() => {
                                    setUnlockTarget(submission);
                                    setDialog('unlock');
                                }}
                            >
                                <KeyRound aria-hidden /> Buka kunci{' '}
                                {submission.examiner ?? 'penguji'}
                            </DropdownMenuItem>
                        ))}
                        {grade.components.map((component) => (
                            <DropdownMenuItem key={component.form_id} asChild>
                                <a
                                    href={print.url({
                                        application: row.applicationId,
                                        form: component.form_id,
                                    })}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer aria-hidden /> Cetak{' '}
                                    {component.form_title}
                                </a>
                            </DropdownMenuItem>
                        ))}
                    </>
                )}
            </RowActions>

            {dialog === 'schedule' && (
                <DefenseFormDialog
                    applicationId={row.applicationId}
                    examiners={examiners}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                />
            )}

            {dialog === 'shift' && schedule !== null && (
                <DefenseFormDialog
                    schedule={schedule}
                    examiners={examiners}
                    action="update"
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                />
            )}

            {dialog === 'absent' && schedule !== null && (
                <DefenseFormDialog
                    schedule={schedule}
                    examiners={examiners}
                    action="absent"
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                />
            )}

            {dialog === 'retake' && schedule !== null && (
                <DefenseFormDialog
                    schedule={schedule}
                    examiners={examiners}
                    action="retake"
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                />
            )}

            {dialog === 'release' && (
                <ReleaseDialog
                    row={row}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                />
            )}

            {dialog === 'unlock' && unlockTarget !== null && (
                <UnlockDialog
                    target={unlockTarget}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                            setUnlockTarget(null);
                        }
                    }}
                />
            )}
        </>
    );
}
