import { useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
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
import { store as storeSession } from '@/routes/defense/session';
import type { DefensePoolRow, ExaminerOption } from '@/types/defense';

type Payload = {
    application_ids: number[];
    scheduled_date: string;
    starts_at: string;
    room: string;
    examiner_external_person_id: number;
    acknowledge_conflict: boolean;
};

const selectClass =
    'h-touch w-full rounded-md border border-input bg-transparent px-3 py-2 text-body-md shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

/**
 * Book several students into one defense session (date + time + room +
 * examiner). The pool only offers students the backend will accept; the clash
 * is acknowledged once for the whole batch.
 */
export function DefenseSessionDialog({
    examiners,
    students,
    trigger,
}: {
    examiners: ExaminerOption[];
    students: DefensePoolRow[];
    trigger?: React.ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const eligible = students.filter((student) => student.can_schedule);

    const form = useForm<Payload>({
        application_ids: [],
        scheduled_date: new Date().toISOString().slice(0, 10),
        starts_at: '08:00',
        room: '',
        examiner_external_person_id: examiners[0]?.id ?? 0,
        acknowledge_conflict: false,
    });

    useEffect(() => {
        if (!open) {
            return;
        }

        form.reset();
        form.clearErrors();
        // Reset the batch only when the dialog opens.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const errors = form.errors as Record<string, string | undefined>;
    const hasConflict = Boolean(errors.conflicts);

    const toggle = (id: number, checked: boolean): void => {
        form.setData(
            'application_ids',
            checked
                ? [...form.data.application_ids, id]
                : form.data.application_ids.filter((value) => value !== id),
        );
    };

    const submit = (): void => {
        form.post(storeSession.url(), {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        });
    };

    const canSubmit =
        eligible.length > 0 &&
        form.data.application_ids.length > 0 &&
        !(hasConflict && !form.data.acknowledge_conflict);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                {trigger ?? (
                    <Button type="button">
                        <Plus aria-hidden /> {copy.defense.create}
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{copy.defense.create}</DialogTitle>
                    <DialogDescription>
                        Beberapa siswa dalam satu tanggal, jam, ruang, dan
                        penguji. {copy.defense.conflictWarning}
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
                                htmlFor="session-date"
                            >
                                {copy.defense.date}
                            </label>
                            <Input
                                id="session-date"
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
                                htmlFor="session-time"
                            >
                                {copy.defense.time}
                            </label>
                            <Input
                                id="session-time"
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
                        <label className="text-body-sm" htmlFor="session-room">
                            {copy.defense.room}
                        </label>
                        <Input
                            id="session-room"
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
                            htmlFor="session-examiner"
                        >
                            {copy.defense.examiner}
                        </label>
                        <select
                            id="session-examiner"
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

                    <div className="grid gap-2">
                        <div className="flex items-center justify-between">
                            <p className="text-body-sm font-medium">
                                {copy.defense.pickStudents}
                            </p>
                            <p className="text-label-sm text-muted-foreground">
                                {form.data.application_ids.length} dipilih
                            </p>
                        </div>

                        {eligible.length === 0 ? (
                            <p className="rounded-md border border-dashed p-3 text-body-sm text-muted-foreground">
                                {copy.defense.noEligible}
                            </p>
                        ) : (
                            <ul className="max-h-64 divide-y overflow-y-auto rounded-md border">
                                {eligible.map((student) => (
                                    <li key={student.application_id}>
                                        <label className="flex min-h-touch cursor-pointer items-center gap-3 p-3">
                                            <Checkbox
                                                checked={form.data.application_ids.includes(
                                                    student.application_id,
                                                )}
                                                onCheckedChange={(value) =>
                                                    toggle(
                                                        student.application_id,
                                                        value === true,
                                                    )
                                                }
                                            />
                                            <span className="min-w-0">
                                                <span className="block text-body-sm font-medium">
                                                    {student.student ??
                                                        copy.defense.student}
                                                </span>
                                                <span className="block text-label-sm text-muted-foreground">
                                                    {student.classroom ?? '-'}
                                                </span>
                                            </span>
                                        </label>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <InputError
                            message={
                                errors.application_ids ??
                                errors['application_ids.0']
                            }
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
                            disabled={form.processing || !canSubmit}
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
