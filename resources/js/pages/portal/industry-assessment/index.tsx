import { Head, useForm } from '@inertiajs/react';
import { Send } from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { copy } from '@/copy';
import { submit } from '@/routes/external/industry-assessment';
import type {
    IndustryMatrixForm,
    IndustryMatrixStudent,
} from '@/types/assessment';

type ScoreRow = {
    item_id: number;
    score: string;
    time_allocation: string;
};

type MatrixPayload = {
    scores: ScoreRow[];
    sick_count: string;
    permit_count: string;
    absent_count: string;
    notes: string;
};

function allItems(form: IndustryMatrixForm): { id: number }[] {
    return form.sections.flatMap((section) => section.items);
}

function isComplete(payload: MatrixPayload): boolean {
    return payload.scores.every((row) => {
        const value = Number(row.score);

        return row.score.trim() !== '' && value >= 0 && value <= 100;
    });
}

function StudentCard({
    student,
    form,
}: {
    student: IndustryMatrixStudent;
    form: IndustryMatrixForm;
}) {
    const editor = useForm<MatrixPayload>({
        scores: allItems(form).map((item) => ({
            item_id: item.id,
            score: '',
            time_allocation: '',
        })),
        sick_count: '',
        permit_count: '',
        absent_count: '',
        notes: '',
    });

    const errors = editor.errors as Record<string, string | undefined>;
    const complete = isComplete(editor.data);

    const updateScore = (index: number, patch: Partial<ScoreRow>): void => {
        editor.setData(
            'scores',
            editor.data.scores.map((row, current) =>
                current === index ? { ...row, ...patch } : row,
            ),
        );
    };

    return (
        <Card>
            <CardHeader className="gap-1">
                <CardTitle className="text-base">
                    {student.name ?? 'Siswa'}
                </CardTitle>
                <p className="text-body-sm text-muted-foreground">
                    {student.nis} · {student.classroom}
                </p>
            </CardHeader>
            <CardContent className="space-y-4">
                <InputError message={errors.scores} />

                <div className="overflow-x-auto">
                    <table className="w-full min-w-[24rem] border-collapse text-body-sm">
                        <thead>
                            <tr className="border-b text-left">
                                <th className="py-2 pr-2 font-medium">Butir</th>
                                <th className="w-24 py-2 pr-2 font-medium">
                                    {copy.penilaian.matrix.score}
                                </th>
                                {form.uses_time_allocation && (
                                    <th className="w-32 py-2 font-medium">
                                        {copy.penilaian.matrix.timeAllocation}
                                    </th>
                                )}
                            </tr>
                        </thead>
                        <tbody>
                            {form.sections.map((section) => (
                                <SectionRows
                                    key={section.id}
                                    section={section}
                                    showTime={form.uses_time_allocation}
                                    rows={editor.data.scores}
                                    onScore={updateScore}
                                />
                            ))}
                        </tbody>
                    </table>
                </div>

                {form.has_attendance && (
                    <div className="grid gap-3 sm:grid-cols-3">
                        <LabeledInput
                            label={copy.penilaian.matrix.sick}
                            value={editor.data.sick_count}
                            onChange={(value) =>
                                editor.setData('sick_count', value)
                            }
                        />
                        <LabeledInput
                            label={copy.penilaian.matrix.permit}
                            value={editor.data.permit_count}
                            onChange={(value) =>
                                editor.setData('permit_count', value)
                            }
                        />
                        <LabeledInput
                            label={copy.penilaian.matrix.absent}
                            value={editor.data.absent_count}
                            onChange={(value) =>
                                editor.setData('absent_count', value)
                            }
                        />
                    </div>
                )}

                {form.has_notes && (
                    <div className="grid gap-1">
                        <label
                            className="text-body-sm"
                            htmlFor={`notes-${student.application_id}`}
                        >
                            {copy.penilaian.matrix.notes}
                        </label>
                        <Textarea
                            id={`notes-${student.application_id}`}
                            value={editor.data.notes}
                            rows={2}
                            onChange={(event) =>
                                editor.setData('notes', event.target.value)
                            }
                        />
                    </div>
                )}

                <div className="flex items-center justify-between gap-3">
                    {!complete && (
                        <p className="text-body-sm text-destructive">
                            {copy.penilaian.matrix.incomplete}
                        </p>
                    )}
                    <Button
                        type="button"
                        className="ml-auto"
                        disabled={!complete || editor.processing}
                        onClick={() =>
                            editor.post(
                                submit.url({
                                    application: student.application_id,
                                }),
                                { preserveScroll: true },
                            )
                        }
                    >
                        {editor.processing ? <Spinner /> : <Send aria-hidden />}
                        {copy.penilaian.matrix.submit}
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

function SectionRows({
    section,
    showTime,
    rows,
    onScore,
}: {
    section: IndustryMatrixForm['sections'][number];
    showTime: boolean;
    rows: ScoreRow[];
    onScore: (index: number, patch: Partial<ScoreRow>) => void;
}) {
    const baseIndex = rows.findIndex(
        (row) => row.item_id === section.items[0]?.id,
    );

    return (
        <>
            <tr className="border-b bg-muted/40">
                <td
                    colSpan={showTime ? 3 : 2}
                    className="py-2 font-semibold uppercase"
                >
                    {section.title}
                </td>
            </tr>
            {section.description !== null && section.items.length === 0 && (
                <tr className="border-b">
                    <td
                        colSpan={showTime ? 3 : 2}
                        className="py-2 text-muted-foreground italic"
                    >
                        {section.description}
                    </td>
                </tr>
            )}
            {section.items.map((item, itemIndex) => {
                const index = baseIndex === -1 ? -1 : baseIndex + itemIndex;

                if (index === -1) {
                    return null;
                }

                return (
                    <tr key={item.id} className="border-b last:border-b-0">
                        <td className="py-2 pr-2 align-top">
                            <p>{item.label}</p>
                            {item.description !== null && (
                                <p className="text-body-sm text-muted-foreground">
                                    {item.description}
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
                                aria-label={`${copy.penilaian.matrix.score} ${item.label}`}
                                value={rows[index].score}
                                onChange={(event) =>
                                    onScore(index, {
                                        score: event.target.value,
                                    })
                                }
                            />
                        </td>
                        {showTime && (
                            <td className="py-2 align-top">
                                <Input
                                    type="number"
                                    min={0}
                                    inputMode="decimal"
                                    aria-label={`${copy.penilaian.matrix.timeAllocation} ${item.label}`}
                                    value={rows[index].time_allocation}
                                    onChange={(event) =>
                                        onScore(index, {
                                            time_allocation: event.target.value,
                                        })
                                    }
                                />
                            </td>
                        )}
                    </tr>
                );
            })}
        </>
    );
}

function LabeledInput({
    label,
    value,
    onChange,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
}) {
    return (
        <label className="grid gap-1 text-body-sm">
            {label}
            <Input
                type="number"
                min={0}
                inputMode="numeric"
                value={value}
                onChange={(event) => onChange(event.target.value)}
            />
        </label>
    );
}

export default function PortalIndustryAssessment({
    person,
    company,
    major,
    form,
    students,
}: {
    person: string | null;
    company: string | null;
    major: string;
    form: IndustryMatrixForm;
    students: IndustryMatrixStudent[];
}) {
    return (
        <>
            <Head title={copy.penilaian.matrix.title} />

            <div className="space-y-4">
                <Heading
                    title={copy.penilaian.matrix.title}
                    description={copy.penilaian.matrix.description}
                />

                <div className="flex flex-wrap items-center gap-2 text-body-sm text-muted-foreground">
                    <span>{person}</span>
                    <span aria-hidden>·</span>
                    <span>{company}</span>
                    <span aria-hidden>·</span>
                    <span>{major}</span>
                    <Badge variant="secondary">
                        {students.length} {copy.penilaian.matrix.remaining}
                    </Badge>
                </div>

                {students.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-body-sm text-muted-foreground">
                        {copy.penilaian.matrix.empty}
                    </p>
                ) : (
                    students.map((student) => (
                        <StudentCard
                            key={student.application_id}
                            student={student}
                            form={form}
                        />
                    ))
                )}
            </div>
        </>
    );
}
