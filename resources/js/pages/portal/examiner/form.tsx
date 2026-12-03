import { Head, useForm } from '@inertiajs/react';
import { FileText, Send } from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { submit } from '@/routes/external/examiner';
import type { ExaminerForm } from '@/types/defense';

type ScoreRow = {
    item_id: number;
    score: string;
    time_allocation: string;
};

export default function PortalExaminerForm({
    schedule,
    student,
    report_url,
    form,
}: {
    schedule: {
        id: number;
        scheduled_date: string;
        starts_at: string;
        room: string;
    };
    student: { name: string; company: string };
    report_url: string | null;
    form: ExaminerForm;
}) {
    const editor = useForm<{ scores: ScoreRow[] }>({
        scores: form.sections
            .flatMap((section) => section.items)
            .map((item) => ({
                item_id: item.id,
                score: '',
                time_allocation: '',
            })),
    });

    const errors = editor.errors as Record<string, string | undefined>;
    const complete = editor.data.scores.every((row) => {
        const value = Number(row.score);

        return row.score.trim() !== '' && value >= 0 && value <= 100;
    });

    const updateScore = (index: number, patch: Partial<ScoreRow>): void => {
        editor.setData(
            'scores',
            editor.data.scores.map((row, current) =>
                current === index ? { ...row, ...patch } : row,
            ),
        );
    };

    let cursor = -1;

    return (
        <>
            <Head title={copy.defense.examinerPortal.title} />

            <div className="space-y-4">
                <Heading
                    title={student.name}
                    description={`${student.company} · ${new Date(
                        schedule.scheduled_date,
                    ).toLocaleDateString('id-ID')} ${schedule.starts_at} · ${
                        schedule.room
                    }`}
                />

                {report_url !== null ? (
                    <Button asChild variant="outline">
                        <a href={report_url} target="_blank" rel="noreferrer">
                            <FileText aria-hidden />{' '}
                            {copy.defense.examinerPortal.report}
                        </a>
                    </Button>
                ) : (
                    <p className="text-body-sm text-muted-foreground">
                        {copy.defense.examinerPortal.noReport}
                    </p>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            {form.title}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <InputError message={errors.scores} />

                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[24rem] border-collapse text-body-sm">
                                <thead>
                                    <tr className="border-b text-left">
                                        <th className="py-2 pr-2 font-medium">
                                            Butir
                                        </th>
                                        <th className="w-24 py-2 pr-2 font-medium">
                                            {copy.defense.examinerPortal.score}
                                        </th>
                                        {form.uses_time_allocation && (
                                            <th className="w-32 py-2 font-medium">
                                                {
                                                    copy.defense.examinerPortal
                                                        .timeAllocation
                                                }
                                            </th>
                                        )}
                                    </tr>
                                </thead>
                                <tbody>
                                    {form.sections.map((section) => (
                                        <>
                                            <tr
                                                key={`section-${section.id}`}
                                                className="border-b bg-muted/40"
                                            >
                                                <td
                                                    colSpan={
                                                        form.uses_time_allocation
                                                            ? 3
                                                            : 2
                                                    }
                                                    className="py-2 font-semibold uppercase"
                                                >
                                                    {section.title}
                                                </td>
                                            </tr>
                                            {section.items.map((item) => {
                                                cursor += 1;
                                                const index = cursor;

                                                return (
                                                    <tr
                                                        key={item.id}
                                                        className="border-b last:border-b-0"
                                                    >
                                                        <td className="py-2 pr-2 align-top">
                                                            <p>{item.label}</p>
                                                            {item.description !==
                                                                null && (
                                                                <p className="text-body-sm text-muted-foreground">
                                                                    {
                                                                        item.description
                                                                    }
                                                                </p>
                                                            )}
                                                        </td>
                                                        <td className="py-2 pr-2 align-top">
                                                            <Input
                                                                type="number"
                                                                min={0}
                                                                max={100}
                                                                step="0.01"
                                                                inputMode="decimal"
                                                                aria-label={`${copy.defense.examinerPortal.score} ${item.label}`}
                                                                value={
                                                                    editor.data
                                                                        .scores[
                                                                        index
                                                                    ].score
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    updateScore(
                                                                        index,
                                                                        {
                                                                            score: event
                                                                                .target
                                                                                .value,
                                                                        },
                                                                    )
                                                                }
                                                            />
                                                        </td>
                                                        {form.uses_time_allocation && (
                                                            <td className="py-2 align-top">
                                                                <Input
                                                                    type="number"
                                                                    min={0}
                                                                    inputMode="decimal"
                                                                    aria-label={`${copy.defense.examinerPortal.timeAllocation} ${item.label}`}
                                                                    value={
                                                                        editor
                                                                            .data
                                                                            .scores[
                                                                            index
                                                                        ]
                                                                            .time_allocation
                                                                    }
                                                                    onChange={(
                                                                        event,
                                                                    ) =>
                                                                        updateScore(
                                                                            index,
                                                                            {
                                                                                time_allocation:
                                                                                    event
                                                                                        .target
                                                                                        .value,
                                                                            },
                                                                        )
                                                                    }
                                                                />
                                                            </td>
                                                        )}
                                                    </tr>
                                                );
                                            })}
                                        </>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="flex justify-end">
                            <Button
                                type="button"
                                disabled={!complete || editor.processing}
                                onClick={() =>
                                    editor.post(
                                        submit.url({
                                            schedule: schedule.id,
                                        }),
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                {editor.processing ? (
                                    <Spinner />
                                ) : (
                                    <Send aria-hidden />
                                )}
                                {copy.defense.examinerPortal.submit}
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
