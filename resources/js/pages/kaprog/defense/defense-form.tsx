import { useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { absent, retake, store, update } from '@/routes/defense';
import type { DefenseScheduleRow, ExaminerOption } from '@/types/defense';

type Payload = {
    application_id: number | null;
    scheduled_date: string;
    starts_at: string;
    room: string;
    examiner_external_person_id: number;
    acknowledge_conflict: boolean;
};

const selectClass =
    'h-touch w-full rounded-md border border-input bg-transparent px-3 py-2 text-body-md shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

export function DefenseFormDialog({
    trigger,
    applicationId,
    examiners,
    schedule,
    action,
    open: controlledOpen,
    onOpenChange,
}: {
    trigger?: React.ReactNode;
    applicationId?: number;
    examiners: ExaminerOption[];
    schedule?: DefenseScheduleRow;
    action?: 'update' | 'retake' | 'absent';
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
}) {
    const [internalOpen, setInternalOpen] = useState(false);
    const open = controlledOpen ?? internalOpen;
    const setOpen = onOpenChange ?? setInternalOpen;

    const form = useForm<Payload>({
        application_id: applicationId ?? null,
        scheduled_date:
            schedule?.scheduled_date ?? new Date().toISOString().slice(0, 10),
        starts_at: schedule?.starts_at ?? '08:00',
        room: schedule?.room ?? '',
        examiner_external_person_id:
            schedule?.examiner_external_person_id ?? examiners[0]?.id ?? 0,
        acknowledge_conflict: false,
    });

    useEffect(() => {
        if (!open) {
            return;
        }

        form.clearErrors();
        form.setData('acknowledge_conflict', false);
        // Reset acknowledgements only when the dialog opens.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const errors = form.errors as Record<string, string | undefined>;
    const hasConflict = Boolean(errors.conflicts);

    const submit = (): void => {
        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        };

        if (schedule !== undefined) {
            if (action === 'absent') {
                form.post(absent.url(schedule.id), options);
            } else if (action === 'retake') {
                form.post(retake.url(schedule.id), options);
            } else {
                form.patch(update.url(schedule.id), options);
            }
        } else {
            form.post(store.url(), options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            {trigger !== undefined && (
                <DialogTrigger asChild>{trigger}</DialogTrigger>
            )}
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {schedule === undefined
                            ? copy.defense.schedule
                            : copy.defense.shift}
                    </DialogTitle>
                    <DialogDescription>
                        {copy.defense.conflictWarning}
                    </DialogDescription>
                </DialogHeader>

                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit();
                    }}
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1">
                            <label
                                className="text-body-sm"
                                htmlFor="defense-date"
                            >
                                {copy.defense.date}
                            </label>
                            <Input
                                id="defense-date"
                                type="date"
                                value={form.data.scheduled_date}
                                onChange={(event) =>
                                    form.setData(
                                        'scheduled_date',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={errors.scheduled_date} />
                        </div>

                        <div className="grid gap-1">
                            <label
                                className="text-body-sm"
                                htmlFor="defense-time"
                            >
                                {copy.defense.time}
                            </label>
                            <Input
                                id="defense-time"
                                type="time"
                                value={form.data.starts_at}
                                onChange={(event) =>
                                    form.setData(
                                        'starts_at',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={errors.starts_at} />
                        </div>
                    </div>

                    <div className="grid gap-1">
                        <label className="text-body-sm" htmlFor="defense-room">
                            {copy.defense.room}
                        </label>
                        <Input
                            id="defense-room"
                            value={form.data.room}
                            onChange={(event) =>
                                form.setData('room', event.target.value)
                            }
                        />
                        <InputError message={errors.room} />
                    </div>

                    <div className="grid gap-1">
                        <label
                            className="text-body-sm"
                            htmlFor="defense-examiner"
                        >
                            {copy.defense.examiner}
                        </label>
                        <select
                            id="defense-examiner"
                            className={selectClass}
                            value={form.data.examiner_external_person_id}
                            onChange={(event) =>
                                form.setData(
                                    'examiner_external_person_id',
                                    Number(event.target.value),
                                )
                            }
                        >
                            {examiners.map((examiner) => (
                                <option key={examiner.id} value={examiner.id}>
                                    {examiner.full_name}
                                    {examiner.organization
                                        ? ` — ${examiner.organization}`
                                        : ''}
                                </option>
                            ))}
                        </select>
                        <InputError
                            message={errors.examiner_external_person_id}
                        />
                    </div>

                    <InputError message={errors.scheme} />
                    <InputError message={errors.application} />

                    {hasConflict && (
                        <label className="flex items-start gap-3 rounded-md border border-destructive/40 p-3 text-body-sm">
                            <Checkbox
                                checked={form.data.acknowledge_conflict}
                                onCheckedChange={(value) =>
                                    form.setData(
                                        'acknowledge_conflict',
                                        value === true,
                                    )
                                }
                                className="mt-0.5"
                            />
                            <span>
                                <span className="block text-destructive">
                                    {errors.conflicts}
                                </span>
                                {copy.defense.acknowledge}
                            </span>
                        </label>
                    )}

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={
                                form.processing ||
                                (hasConflict && !form.data.acknowledge_conflict)
                            }
                        >
                            {form.processing && <Spinner />}
                            {copy.defense.save}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
