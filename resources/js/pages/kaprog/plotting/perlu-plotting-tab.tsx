import { useForm } from '@inertiajs/react';
import { Building2, GraduationCap, Lightbulb } from 'lucide-react';
import { useMemo } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { assign } from '@/routes/plotting';
import type { PlottingCandidate, TeacherOption } from '@/types/supervision';

function PlotGroup({
    companyPeriodId,
    companyName,
    candidates,
    teachers,
}: {
    companyPeriodId: number;
    companyName: string;
    candidates: PlottingCandidate[];
    teachers: TeacherOption[];
}) {
    const suggested = candidates.find(
        (candidate) => candidate.suggested_teacher !== null,
    )?.suggested_teacher;

    const form = useForm({
        company_period_id: companyPeriodId,
        teacher_user_id: suggested?.id ?? 0,
        application_ids: candidates.map(
            (candidate) => candidate.id,
        ) as number[],
    });

    const toggle = (id: number, checked: boolean): void => {
        form.setData(
            'application_ids',
            checked
                ? [...form.data.application_ids, id]
                : form.data.application_ids.filter((value) => value !== id),
        );
    };

    const submit = (): void => {
        form.post(assign.url(), {
            preserveScroll: true,
            onSuccess: () => form.reset('application_ids'),
        });
    };

    return (
        <Card className="gap-3 py-4">
            <CardHeader className="gap-1 px-4">
                <CardTitle className="flex items-center gap-2 text-base">
                    <Building2
                        className="size-4 text-muted-foreground"
                        aria-hidden
                    />
                    {companyName}
                </CardTitle>
                <p className="text-body-sm text-muted-foreground">
                    {candidates.length} siswa menunggu guru pembimbing.
                </p>
            </CardHeader>

            <CardContent className="space-y-3 px-4">
                <div className="space-y-2">
                    {candidates.map((candidate) => (
                        <label
                            key={candidate.id}
                            className="flex items-start gap-3 rounded-md border p-2 text-body-sm"
                        >
                            <Checkbox
                                checked={form.data.application_ids.includes(
                                    candidate.id,
                                )}
                                onCheckedChange={(checked) =>
                                    toggle(candidate.id, checked === true)
                                }
                            />
                            <span>
                                <span className="flex items-center gap-2 font-medium">
                                    <GraduationCap
                                        className="size-3.5 text-muted-foreground"
                                        aria-hidden
                                    />
                                    {candidate.student.name}
                                </span>
                                <span className="text-muted-foreground">
                                    {candidate.student.nis} ·{' '}
                                    {candidate.classroom.name}
                                </span>
                            </span>
                        </label>
                    ))}
                </div>

                {suggested && (
                    <p className="flex items-center gap-2 text-body-sm text-muted-foreground">
                        <Lightbulb className="size-4" aria-hidden />
                        Saran susulan: {suggested.name}
                    </p>
                )}

                <div className="grid gap-2">
                    <label
                        className="text-label-lg"
                        htmlFor={`guru-${companyPeriodId}`}
                    >
                        Guru pembimbing
                    </label>
                    <select
                        id={`guru-${companyPeriodId}`}
                        className="h-10 rounded-md border border-input bg-background px-3 text-body-sm"
                        value={form.data.teacher_user_id}
                        onChange={(event) =>
                            form.setData(
                                'teacher_user_id',
                                Number(event.target.value),
                            )
                        }
                    >
                        <option value={0}>Pilih guru</option>
                        {teachers.map((teacher) => (
                            <option key={teacher.id} value={teacher.id}>
                                {teacher.name}
                            </option>
                        ))}
                    </select>
                    <InputError message={form.errors.teacher_user_id} />
                    <InputError message={form.errors.application_ids} />
                    <p className="text-body-sm text-muted-foreground">
                        {copy.plotting.capHint}
                    </p>
                </div>

                <Button
                    type="button"
                    onClick={submit}
                    disabled={
                        form.processing ||
                        form.data.teacher_user_id === 0 ||
                        form.data.application_ids.length === 0
                    }
                >
                    {form.processing && <Spinner />} {copy.plotting.assign}
                </Button>
            </CardContent>
        </Card>
    );
}

export function PerluPlottingTab({
    candidates,
    teachers,
}: {
    candidates: PlottingCandidate[];
    teachers: TeacherOption[];
}) {
    const groups = useMemo(() => {
        const map = new Map<
            number,
            { company: string; rows: PlottingCandidate[] }
        >();

        for (const candidate of candidates) {
            const existing = map.get(candidate.company_period_id);

            if (existing) {
                existing.rows.push(candidate);
            } else {
                map.set(candidate.company_period_id, {
                    company: candidate.company.name,
                    rows: [candidate],
                });
            }
        }

        return [...map.entries()];
    }, [candidates]);

    if (groups.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                Semua siswa sedang PKL sudah memiliki guru pembimbing.
            </p>
        );
    }

    return (
        <div className="grid gap-4 lg:grid-cols-2">
            {groups.map(([companyPeriodId, group]) => (
                <PlotGroup
                    key={companyPeriodId}
                    companyPeriodId={companyPeriodId}
                    companyName={group.company}
                    candidates={group.rows}
                    teachers={teachers}
                />
            ))}
        </div>
    );
}
