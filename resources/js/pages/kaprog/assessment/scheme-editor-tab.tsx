import { useForm } from '@inertiajs/react';
import { Check, Copy, Lock, Plus, ScrollText, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { cn } from '@/lib/utils';
import { duplicate, publish, store, update } from '@/routes/assessment/schemes';
import type {
    AssessmentForm,
    GradingScheme,
    MajorOption,
    YearOption,
} from '@/types/assessment';

type ComponentPayload = {
    form_id: number;
    label: string;
    weight: string;
};

type SchemePayload = {
    major_id: number;
    academic_year_id: number;
    passing_score: string;
    components: ComponentPayload[];
};

const selectClass =
    'h-touch w-full rounded-md border border-input bg-transparent px-3 py-2 text-body-md shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50';

function statusLabel(status: GradingScheme['status']): string {
    return {
        draft: copy.penilaian.draft,
        published: copy.penilaian.published,
        archived: copy.penilaian.archived,
    }[status];
}

function statusVariant(
    status: GradingScheme['status'],
): 'default' | 'secondary' | 'outline' {
    if (status === 'published') {
        return 'default';
    }

    return status === 'draft' ? 'secondary' : 'outline';
}

function totalWeight(components: ComponentPayload[]): number {
    return components.reduce(
        (total, component) => total + (Number(component.weight) || 0),
        0,
    );
}

function weightsValid(components: ComponentPayload[]): boolean {
    return (
        components.length >= 1 &&
        components.length <= 2 &&
        Math.abs(totalWeight(components) - 100) < 0.001
    );
}

function evaluableForms(
    forms: AssessmentForm[],
    majorId: number,
    academicYearId: number,
): AssessmentForm[] {
    return forms.filter(
        (form) =>
            !form.is_template &&
            form.major_id === majorId &&
            form.academic_year_id === academicYearId,
    );
}

export function SchemeEditorTab({
    schemes,
    forms,
    majors,
    years,
    selectedSchemeId,
}: {
    schemes: GradingScheme[];
    forms: AssessmentForm[];
    majors: MajorOption[];
    years: YearOption[];
    selectedSchemeId: number | null;
}) {
    const initialId = selectedSchemeId ?? schemes[0]?.id ?? null;
    const [selectedId, setSelectedId] = useState<number | null>(initialId);

    useEffect(() => {
        if (
            selectedSchemeId !== null &&
            schemes.some((scheme) => scheme.id === selectedSchemeId)
        ) {
            setSelectedId(selectedSchemeId);
        }
    }, [selectedSchemeId, schemes]);

    const selected =
        schemes.find((scheme) => scheme.id === selectedId) ??
        schemes[0] ??
        null;

    return (
        <div className="grid gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
            <aside className="space-y-3">
                <div className="flex items-center justify-between gap-2">
                    <h2 className="text-label-lg font-semibold">
                        {copy.penilaian.selectScheme}
                    </h2>
                    <CreateSchemeDialog
                        forms={forms}
                        majors={majors}
                        years={years}
                    />
                </div>

                {schemes.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-4 text-body-sm text-muted-foreground">
                        {copy.penilaian.noSchemes}
                    </p>
                ) : (
                    <div className="space-y-2">
                        {schemes.map((scheme) => (
                            <button
                                key={scheme.id}
                                type="button"
                                aria-pressed={selected?.id === scheme.id}
                                onClick={() => setSelectedId(scheme.id)}
                                className={cn(
                                    'w-full rounded-lg border p-3 text-left',
                                    selected?.id === scheme.id
                                        ? 'border-primary bg-primary/5'
                                        : 'bg-card hover:bg-muted/50',
                                )}
                            >
                                <span className="block text-label-md font-medium">
                                    {scheme.major_name} ·{' '}
                                    {scheme.academic_year_name}
                                </span>
                                <span className="mt-2 flex flex-wrap items-center gap-1">
                                    <Badge
                                        variant={statusVariant(scheme.status)}
                                    >
                                        {statusLabel(scheme.status)}
                                    </Badge>
                                    {scheme.locked_at !== null && (
                                        <Badge variant="outline">
                                            <Lock aria-hidden />{' '}
                                            {copy.penilaian.locked}
                                        </Badge>
                                    )}
                                    {typeof scheme.final_grades_count ===
                                        'number' &&
                                        scheme.final_grades_count > 0 && (
                                            <Badge variant="outline">
                                                {scheme.final_grades_count}{' '}
                                                {
                                                    copy.penilaian
                                                        .finalGradesCount
                                                }
                                            </Badge>
                                        )}
                                </span>
                            </button>
                        ))}
                    </div>
                )}
            </aside>

            {selected === null ? (
                <Empty className="border">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <ScrollText aria-hidden />
                        </EmptyMedia>
                        <EmptyTitle>{copy.penilaian.noSchemes}</EmptyTitle>
                        <EmptyDescription>
                            {copy.penilaian.noSchemesHint}
                        </EmptyDescription>
                    </EmptyHeader>
                </Empty>
            ) : (
                <SchemeEditor
                    key={`${selected.id}-${selected.updated_at ?? ''}`}
                    scheme={selected}
                    forms={forms}
                    majors={majors}
                    years={years}
                />
            )}
        </div>
    );
}

function SchemeEditor({
    scheme,
    forms,
    majors,
    years,
}: {
    scheme: GradingScheme;
    forms: AssessmentForm[];
    majors: MajorOption[];
    years: YearOption[];
}) {
    const locked = scheme.locked_at !== null;

    const editor = useForm<SchemePayload>({
        major_id: scheme.major_id,
        academic_year_id: scheme.academic_year_id,
        passing_score: scheme.passing_score ?? '',
        components: scheme.components.map((component) => ({
            form_id: component.form_id,
            label: component.label,
            weight: component.weight,
        })),
    });

    const errors = editor.errors as Record<string, string | undefined>;
    const errorFor = (path: string): string | undefined => errors[path];
    const options = evaluableForms(
        forms,
        editor.data.major_id,
        editor.data.academic_year_id,
    );
    const total = totalWeight(editor.data.components);
    const valid = weightsValid(editor.data.components);

    const save = () => {
        editor.put(update.url(scheme.id), { preserveScroll: true });
    };

    return (
        <div className="space-y-4">
            {locked && (
                <div className="rounded-lg border border-dashed p-4 text-body-sm">
                    {copy.penilaian.schemeLockedHint}
                </div>
            )}

            <Card>
                <CardHeader className="gap-3">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <CardTitle>
                                {scheme.major_name} ·{' '}
                                {scheme.academic_year_name}
                            </CardTitle>
                            <p className="mt-1 flex flex-wrap items-center gap-2 text-body-sm text-muted-foreground">
                                <Badge variant={statusVariant(scheme.status)}>
                                    {statusLabel(scheme.status)}
                                </Badge>
                                {scheme.published_at && (
                                    <span>
                                        Terbit{' '}
                                        {new Date(
                                            scheme.published_at,
                                        ).toLocaleDateString('id-ID')}
                                    </span>
                                )}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <DuplicateSchemeDialog
                                scheme={scheme}
                                majors={majors}
                                years={years}
                            />
                            {!locked && (
                                <PublishSchemeDialog
                                    scheme={scheme}
                                    disabled={!valid}
                                />
                            )}
                            {!locked && (
                                <Button
                                    type="button"
                                    onClick={save}
                                    disabled={editor.processing}
                                >
                                    {editor.processing && <Spinner />}
                                    {copy.penilaian.saveScheme}
                                </Button>
                            )}
                        </div>
                    </div>
                </CardHeader>

                <CardContent className="space-y-6">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1">
                            <label
                                className="text-body-sm"
                                htmlFor="scheme-passing"
                            >
                                {copy.penilaian.passingScore}
                            </label>
                            <Input
                                id="scheme-passing"
                                type="number"
                                min={0}
                                max={100}
                                step="0.01"
                                value={editor.data.passing_score}
                                disabled={locked}
                                aria-invalid={Boolean(errors.passing_score)}
                                onChange={(event) =>
                                    editor.setData(
                                        'passing_score',
                                        event.target.value,
                                    )
                                }
                            />
                            <p className="text-body-sm text-muted-foreground">
                                {copy.penilaian.passingScoreHint}
                            </p>
                            <InputError message={errors.passing_score} />
                        </div>

                        <div className="grid content-start gap-1">
                            <span className="text-body-sm">
                                {copy.penilaian.weightTotal}
                            </span>
                            <p
                                className={cn(
                                    'text-title-md rounded-md border px-3 py-2 font-mono',
                                    valid
                                        ? 'border-primary/40 text-foreground'
                                        : 'border-destructive text-destructive',
                                )}
                                aria-live="polite"
                            >
                                {total.toFixed(2)}%
                            </p>
                            {!valid && (
                                <p className="text-body-sm text-destructive">
                                    {copy.penilaian.weightInvalid}
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="space-y-3">
                        <div className="flex items-center justify-between gap-2">
                            <h3 className="text-label-lg font-semibold">
                                Komponen penilaian
                            </h3>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={
                                    locked || editor.data.components.length >= 2
                                }
                                onClick={() =>
                                    editor.setData('components', [
                                        ...editor.data.components,
                                        {
                                            form_id: options[0]?.id ?? 0,
                                            label: options[0]?.title ?? '',
                                            weight: '0',
                                        },
                                    ])
                                }
                            >
                                <Plus aria-hidden />{' '}
                                {copy.penilaian.addComponent}
                            </Button>
                        </div>

                        <InputError message={errors.components} />

                        {editor.data.components.length === 0 && (
                            <p className="rounded-lg border border-dashed p-4 text-body-sm text-muted-foreground">
                                Tambahkan satu komponen industri atau sidang.
                            </p>
                        )}

                        {editor.data.components.map((component, index) => (
                            <ComponentRow
                                key={`component-${index}`}
                                component={component}
                                index={index}
                                options={options}
                                disabled={locked}
                                errorFor={errorFor}
                                onChange={(patch) =>
                                    editor.setData(
                                        'components',
                                        editor.data.components.map(
                                            (current, currentIndex) =>
                                                currentIndex === index
                                                    ? { ...current, ...patch }
                                                    : current,
                                        ),
                                    )
                                }
                                onRemove={() =>
                                    editor.setData(
                                        'components',
                                        editor.data.components.filter(
                                            (_current, currentIndex) =>
                                                currentIndex !== index,
                                        ),
                                    )
                                }
                            />
                        ))}
                    </div>

                    {!locked && (
                        <div className="flex justify-end border-t pt-4">
                            <Button
                                type="button"
                                onClick={save}
                                disabled={editor.processing}
                            >
                                {editor.processing && <Spinner />}
                                {copy.penilaian.saveScheme}
                            </Button>
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}

function ComponentRow({
    component,
    index,
    options,
    disabled,
    errorFor,
    onChange,
    onRemove,
}: {
    component: ComponentPayload;
    index: number;
    options: AssessmentForm[];
    disabled: boolean;
    errorFor: (path: string) => string | undefined;
    onChange: (patch: Partial<ComponentPayload>) => void;
    onRemove: () => void;
}) {
    const industry = options.filter(
        (form) => form.assessor_type === 'industry',
    );
    const defense = options.filter((form) => form.assessor_type === 'defense');

    return (
        <div className="space-y-3 rounded-lg border bg-muted/20 p-4">
            <div className="flex items-center justify-between gap-2">
                <p className="text-label-md font-medium">
                    Komponen {index + 1}
                </p>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label={`Hapus komponen ${index + 1}`}
                    disabled={disabled}
                    onClick={onRemove}
                >
                    <Trash2 aria-hidden />
                </Button>
            </div>

            <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_7rem]">
                <div className="grid gap-1">
                    <label
                        className="text-body-sm"
                        htmlFor={`component-${index}-form`}
                    >
                        Formulir sumber
                    </label>
                    <select
                        id={`component-${index}-form`}
                        className={selectClass}
                        value={component.form_id}
                        disabled={disabled}
                        onChange={(event) => {
                            const formId = Number(event.target.value);
                            const form = options.find(
                                (option) => option.id === formId,
                            );

                            onChange({
                                form_id: formId,
                                label: form?.title ?? component.label,
                            });
                        }}
                    >
                        {options.length === 0 && (
                            <option value={0}>Belum ada formulir</option>
                        )}
                        {industry.length > 0 && (
                            <optgroup label="Pembimbing industri">
                                {industry.map((form) => (
                                    <option key={form.id} value={form.id}>
                                        {form.title}
                                    </option>
                                ))}
                            </optgroup>
                        )}
                        {defense.length > 0 && (
                            <optgroup label="Penguji sidang">
                                {defense.map((form) => (
                                    <option key={form.id} value={form.id}>
                                        {form.title}
                                    </option>
                                ))}
                            </optgroup>
                        )}
                    </select>
                    <InputError
                        message={errorFor(`components.${index}.form_id`)}
                    />
                </div>

                <div className="grid gap-1">
                    <label
                        className="text-body-sm"
                        htmlFor={`component-${index}-weight`}
                    >
                        Bobot (%)
                    </label>
                    <Input
                        id={`component-${index}-weight`}
                        type="number"
                        min={0.01}
                        max={100}
                        step="0.01"
                        value={component.weight}
                        disabled={disabled}
                        aria-invalid={Boolean(
                            errorFor(`components.${index}.weight`),
                        )}
                        onChange={(event) =>
                            onChange({ weight: event.target.value })
                        }
                    />
                    <InputError
                        message={errorFor(`components.${index}.weight`)}
                    />
                </div>
            </div>

            <div className="grid gap-1">
                <label
                    className="text-body-sm"
                    htmlFor={`component-${index}-label`}
                >
                    Label komponen
                </label>
                <Input
                    id={`component-${index}-label`}
                    value={component.label}
                    disabled={disabled}
                    onChange={(event) =>
                        onChange({ label: event.target.value })
                    }
                />
                <InputError message={errorFor(`components.${index}.label`)} />
            </div>
        </div>
    );
}

function PublishSchemeDialog({
    scheme,
    disabled,
}: {
    scheme: GradingScheme;
    disabled: boolean;
}) {
    const [open, setOpen] = useState(false);
    const publisher = useForm({});

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button" variant="secondary" disabled={disabled}>
                    <Check aria-hidden /> {copy.penilaian.publish}
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{copy.penilaian.publish}</DialogTitle>
                    <DialogDescription>
                        {copy.penilaian.publishHint}
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => setOpen(false)}
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        disabled={publisher.processing}
                        onClick={() =>
                            publisher.post(publish.url(scheme.id), {
                                preserveScroll: true,
                                onSuccess: () => setOpen(false),
                            })
                        }
                    >
                        {publisher.processing && <Spinner />}
                        {copy.penilaian.publish}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function CreateSchemeDialog({
    forms,
    majors,
    years,
}: {
    forms: AssessmentForm[];
    majors: MajorOption[];
    years: YearOption[];
}) {
    const [open, setOpen] = useState(false);

    const defaultMajor = majors[0]?.id ?? 0;
    const defaultYear =
        years.find((year) => year.is_current)?.id ?? years[0]?.id ?? 0;

    const editor = useForm<SchemePayload>({
        major_id: defaultMajor,
        academic_year_id: defaultYear,
        passing_score: '',
        components: [],
    });

    useEffect(() => {
        if (!open) {
            return;
        }

        const options = evaluableForms(forms, defaultMajor, defaultYear);

        editor.setData({
            major_id: defaultMajor,
            academic_year_id: defaultYear,
            passing_score: '',
            components: options[0]
                ? [
                      {
                          form_id: options[0].id,
                          label: options[0].title,
                          weight: '100',
                      },
                  ]
                : [],
        });
        editor.clearErrors();
        // Reset only when the dialog opens.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const errors = editor.errors as Record<string, string | undefined>;
    const options = evaluableForms(
        forms,
        editor.data.major_id,
        editor.data.academic_year_id,
    );
    const total = totalWeight(editor.data.components);
    const valid = weightsValid(editor.data.components);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button" size="sm" variant="outline">
                    <Plus aria-hidden /> {copy.penilaian.createScheme}
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>{copy.penilaian.createScheme}</DialogTitle>
                    <DialogDescription>
                        Skema disusun dari formulir periode ini, lalu disimpan
                        sebagai draf sampai diterbitkan.
                    </DialogDescription>
                </DialogHeader>

                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        editor.post(store.url(), {
                            preserveScroll: true,
                            onSuccess: () => setOpen(false),
                        });
                    }}
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="grid gap-1">
                            <label
                                className="text-body-sm"
                                htmlFor="new-scheme-major"
                            >
                                Jurusan
                            </label>
                            <select
                                id="new-scheme-major"
                                className={selectClass}
                                value={editor.data.major_id}
                                onChange={(event) => {
                                    const majorId = Number(event.target.value);
                                    const next = evaluableForms(
                                        forms,
                                        majorId,
                                        editor.data.academic_year_id,
                                    );

                                    editor.setData({
                                        ...editor.data,
                                        major_id: majorId,
                                        components: next[0]
                                            ? [
                                                  {
                                                      form_id: next[0].id,
                                                      label: next[0].title,
                                                      weight: '100',
                                                  },
                                              ]
                                            : [],
                                    });
                                }}
                            >
                                {majors.map((major) => (
                                    <option key={major.id} value={major.id}>
                                        {major.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.major_id} />
                        </div>

                        <div className="grid gap-1">
                            <label
                                className="text-body-sm"
                                htmlFor="new-scheme-year"
                            >
                                Periode
                            </label>
                            <select
                                id="new-scheme-year"
                                className={selectClass}
                                value={editor.data.academic_year_id}
                                onChange={(event) => {
                                    const yearId = Number(event.target.value);
                                    const next = evaluableForms(
                                        forms,
                                        editor.data.major_id,
                                        yearId,
                                    );

                                    editor.setData({
                                        ...editor.data,
                                        academic_year_id: yearId,
                                        components: next[0]
                                            ? [
                                                  {
                                                      form_id: next[0].id,
                                                      label: next[0].title,
                                                      weight: '100',
                                                  },
                                              ]
                                            : [],
                                    });
                                }}
                            >
                                {years.map((year) => (
                                    <option key={year.id} value={year.id}>
                                        {year.name}
                                        {year.is_current ? ' (aktif)' : ''}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.academic_year_id} />
                        </div>
                    </div>

                    <div className="grid gap-1">
                        <label
                            className="text-body-sm"
                            htmlFor="new-scheme-passing"
                        >
                            {copy.penilaian.passingScore}
                        </label>
                        <Input
                            id="new-scheme-passing"
                            type="number"
                            min={0}
                            max={100}
                            step="0.01"
                            value={editor.data.passing_score}
                            onChange={(event) =>
                                editor.setData(
                                    'passing_score',
                                    event.target.value,
                                )
                            }
                        />
                        <InputError message={errors.passing_score} />
                    </div>

                    <div className="grid gap-1">
                        <label
                            className="text-body-sm"
                            htmlFor="new-scheme-form"
                        >
                            Formulir komponen pertama
                        </label>
                        <select
                            id="new-scheme-form"
                            className={selectClass}
                            value={editor.data.components[0]?.form_id ?? 0}
                            onChange={(event) => {
                                const formId = Number(event.target.value);
                                const form = options.find(
                                    (option) => option.id === formId,
                                );

                                editor.setData('components', [
                                    {
                                        form_id: formId,
                                        label: form?.title ?? '',
                                        weight: '100',
                                    },
                                ]);
                            }}
                        >
                            {options.length === 0 && (
                                <option value={0}>
                                    Belum ada formulir periode ini
                                </option>
                            )}
                            {options.map((form) => (
                                <option key={form.id} value={form.id}>
                                    {form.title}
                                </option>
                            ))}
                        </select>
                        <p className="text-body-sm text-muted-foreground">
                            {options.length === 0
                                ? 'Duplikat template sekolah ke periode ini dahulu di tab Formulir.'
                                : 'Komponen kedua dan bobot dapat diatur setelah skema dibuat.'}
                        </p>
                        <InputError
                            message={errorForComponent(errors, 'form_id')}
                        />
                    </div>

                    <div className="flex items-center justify-between rounded-md border px-3 py-2 text-body-sm">
                        <span>{copy.penilaian.weightTotal}</span>
                        <span
                            className={cn(
                                'font-mono',
                                valid ? 'text-foreground' : 'text-destructive',
                            )}
                        >
                            {total.toFixed(2)}%
                        </span>
                    </div>
                    <InputError message={errors.components} />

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
                                editor.processing ||
                                options.length === 0 ||
                                !valid
                            }
                        >
                            {editor.processing && <Spinner />}
                            {copy.penilaian.saveScheme}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function errorForComponent(
    errors: Record<string, string | undefined>,
    key: string,
): string | undefined {
    return errors[`components.0.${key}`];
}

function DuplicateSchemeDialog({
    scheme,
    majors,
    years,
}: {
    scheme: GradingScheme;
    majors: MajorOption[];
    years: YearOption[];
}) {
    const [open, setOpen] = useState(false);

    const duplication = useForm({
        major_id: scheme.major_id,
        academic_year_id: scheme.academic_year_id,
    });

    const errors = duplication.errors as Record<string, string | undefined>;

    useEffect(() => {
        if (!open) {
            return;
        }

        duplication.setData({
            major_id: scheme.major_id,
            academic_year_id: scheme.academic_year_id,
        });
        duplication.clearErrors();
        // Reset only when the dialog opens.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button" variant="outline">
                    <Copy aria-hidden /> {copy.penilaian.duplicateScheme}
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{copy.penilaian.duplicateScheme}</DialogTitle>
                    <DialogDescription>
                        Salinan dibuat sebagai draf pada jurusan dan periode
                        tujuan, tanpa mengubah skema asal.
                    </DialogDescription>
                </DialogHeader>

                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        duplication.post(duplicate.url(scheme.id), {
                            preserveScroll: true,
                            onSuccess: () => setOpen(false),
                        });
                    }}
                >
                    <div className="grid gap-1">
                        <label
                            className="text-body-sm"
                            htmlFor="copy-scheme-major"
                        >
                            Jurusan tujuan
                        </label>
                        <select
                            id="copy-scheme-major"
                            className={selectClass}
                            value={duplication.data.major_id}
                            onChange={(event) =>
                                duplication.setData(
                                    'major_id',
                                    Number(event.target.value),
                                )
                            }
                        >
                            {majors.map((major) => (
                                <option key={major.id} value={major.id}>
                                    {major.name}
                                </option>
                            ))}
                        </select>
                        <InputError message={errors.major_id} />
                    </div>

                    <div className="grid gap-1">
                        <label
                            className="text-body-sm"
                            htmlFor="copy-scheme-year"
                        >
                            Periode tujuan
                        </label>
                        <select
                            id="copy-scheme-year"
                            className={selectClass}
                            value={duplication.data.academic_year_id}
                            onChange={(event) =>
                                duplication.setData(
                                    'academic_year_id',
                                    Number(event.target.value),
                                )
                            }
                        >
                            {years.map((year) => (
                                <option key={year.id} value={year.id}>
                                    {year.name}
                                    {year.is_current ? ' (aktif)' : ''}
                                </option>
                            ))}
                        </select>
                        <InputError message={errors.academic_year_id} />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button type="submit" disabled={duplication.processing}>
                            {duplication.processing && <Spinner />}
                            {copy.penilaian.duplicateScheme}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
