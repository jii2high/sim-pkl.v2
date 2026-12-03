import { useForm } from '@inertiajs/react';
import { Copy, FilePlus2, FileText, Lock } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
import { duplicate, store, update } from '@/routes/assessment/forms';
import type {
    AssessmentForm,
    AssessorType,
    MajorOption,
    YearOption,
} from '@/types/assessment';
import { FormPreview } from './form-preview';
import {
    emptySection,
    FormStructureEditor,
    type SectionPayload,
} from './form-structure-editor';

type FormPayload = {
    major_id: number;
    academic_year_id: number;
    title: string;
    assessor_type: AssessorType;
    uses_time_allocation: boolean;
    has_attendance: boolean;
    has_notes: boolean;
    sections: SectionPayload[];
};

const selectClass =
    'h-touch w-full rounded-md border border-input bg-transparent px-3 py-2 text-body-md shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

function assessorLabel(type: AssessorType): string {
    return type === 'industry' ? 'Pembimbing industri' : 'Penguji sidang';
}

function locationLabel(form: AssessmentForm): string {
    return form.is_template
        ? copy.penilaian.template
        : (form.academic_year_name ?? 'Periode belum diisi');
}

export function FormEditorTab({
    forms,
    majors,
    years,
    selectedFormId,
}: {
    forms: AssessmentForm[];
    majors: MajorOption[];
    years: YearOption[];
    selectedFormId: number | null;
}) {
    const initialId = selectedFormId ?? forms[0]?.id ?? null;
    const [selectedId, setSelectedId] = useState<number | null>(initialId);

    useEffect(() => {
        if (
            selectedFormId !== null &&
            forms.some((form) => form.id === selectedFormId)
        ) {
            setSelectedId(selectedFormId);
        }
    }, [selectedFormId, forms]);

    const selected =
        forms.find((form) => form.id === selectedId) ?? forms[0] ?? null;

    return (
        <div className="grid gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
            <aside className="space-y-3">
                <div className="flex items-center justify-between gap-2">
                    <h2 className="text-label-lg font-semibold">
                        {copy.penilaian.selectForm}
                    </h2>
                    <CreateFormDialog majors={majors} years={years} />
                </div>

                {forms.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-4 text-body-sm text-muted-foreground">
                        {copy.penilaian.noForms}
                    </p>
                ) : (
                    <div className="space-y-2">
                        {forms.map((form) => (
                            <button
                                key={form.id}
                                type="button"
                                aria-pressed={selected?.id === form.id}
                                onClick={() => setSelectedId(form.id)}
                                className={
                                    selected?.id === form.id
                                        ? 'w-full rounded-lg border border-primary bg-primary/5 p-3 text-left'
                                        : 'w-full rounded-lg border bg-card p-3 text-left hover:bg-muted/50'
                                }
                            >
                                <span className="block text-label-md font-medium">
                                    {form.title}
                                </span>
                                <span className="mt-1 block text-body-sm text-muted-foreground">
                                    {form.major_name} · {locationLabel(form)}
                                </span>
                                <span className="mt-2 flex flex-wrap items-center gap-1">
                                    <Badge variant="secondary">
                                        {assessorLabel(form.assessor_type)}
                                    </Badge>
                                    {form.is_template && (
                                        <Badge variant="outline">
                                            Template
                                        </Badge>
                                    )}
                                    {form.locked_at !== null && (
                                        <Badge variant="outline">
                                            <Lock aria-hidden /> Terkunci
                                        </Badge>
                                    )}
                                    {typeof form.submissions_count ===
                                        'number' &&
                                        form.submissions_count > 0 && (
                                            <Badge variant="outline">
                                                {form.submissions_count} nilai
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
                            <FileText aria-hidden />
                        </EmptyMedia>
                        <EmptyTitle>{copy.penilaian.noForms}</EmptyTitle>
                        <EmptyDescription>
                            {copy.penilaian.noFormsHint}
                        </EmptyDescription>
                    </EmptyHeader>
                </Empty>
            ) : (
                <FormEditor
                    key={`${selected.id}-${selected.updated_at ?? ''}`}
                    form={selected}
                    majors={majors}
                    years={years}
                />
            )}
        </div>
    );
}

function FormEditor({
    form,
    majors,
    years,
}: {
    form: AssessmentForm;
    majors: MajorOption[];
    years: YearOption[];
}) {
    const readOnly = form.is_template || form.locked_at !== null;

    const defaultYear =
        form.academic_year_id ??
        years.find((year) => year.is_current)?.id ??
        years[0]?.id ??
        0;

    const editor = useForm<FormPayload>({
        major_id: form.major_id,
        academic_year_id: defaultYear,
        title: form.title,
        assessor_type: form.assessor_type,
        uses_time_allocation: form.uses_time_allocation,
        has_attendance: form.has_attendance,
        has_notes: form.has_notes,
        sections: form.sections.map((section) => ({
            title: section.title,
            description: section.description ?? '',
            items: section.items.map((item) => ({
                label: item.label,
                description: item.description ?? '',
            })),
        })),
    });

    const errors = editor.errors as Record<string, string | undefined>;
    const errorFor = (path: string): string | undefined => errors[path];

    const majorName =
        majors.find((major) => major.id === editor.data.major_id)?.name ??
        form.major_name ??
        'Jurusan';

    const submit = () => {
        editor.put(update.url(form.id), { preserveScroll: true });
    };

    return (
        <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,0.85fr)]">
            <div className="space-y-4">
                {form.is_template && (
                    <div className="rounded-lg border border-dashed p-4 text-body-sm">
                        {copy.penilaian.templateHint}
                    </div>
                )}

                {!form.is_template && form.locked_at !== null && (
                    <div className="rounded-lg border border-dashed p-4 text-body-sm">
                        {copy.penilaian.lockedHint}
                    </div>
                )}

                <Card>
                    <CardHeader className="gap-3">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <CardTitle>{form.title}</CardTitle>
                                <p className="mt-1 text-body-sm text-muted-foreground">
                                    {majorName} · {locationLabel(form)}
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <DuplicateFormDialog
                                    form={form}
                                    majors={majors}
                                    years={years}
                                />
                                {!readOnly && (
                                    <Button
                                        type="button"
                                        onClick={submit}
                                        disabled={editor.processing}
                                    >
                                        {editor.processing && <Spinner />}
                                        {copy.penilaian.save}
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
                                    htmlFor="form-title"
                                >
                                    Judul formulir
                                </label>
                                <Input
                                    id="form-title"
                                    value={editor.data.title}
                                    disabled={readOnly}
                                    aria-invalid={Boolean(errors.title)}
                                    onChange={(event) =>
                                        editor.setData(
                                            'title',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError message={errors.title} />
                            </div>

                            <div className="grid gap-1">
                                <span className="text-body-sm">Penilai</span>
                                <p className="rounded-md border border-dashed px-3 py-2 text-body-md">
                                    {assessorLabel(editor.data.assessor_type)}
                                </p>
                            </div>

                            <div className="grid gap-1">
                                <span className="text-body-sm">Jurusan</span>
                                <p className="rounded-md border border-dashed px-3 py-2 text-body-md">
                                    {majorName}
                                </p>
                            </div>

                            <div className="grid gap-1">
                                <span className="text-body-sm">Periode</span>
                                <p className="rounded-md border border-dashed px-3 py-2 text-body-md">
                                    {form.is_template
                                        ? 'Semua periode'
                                        : (form.academic_year_name ?? '—')}
                                </p>
                            </div>
                        </div>

                        <fieldset className="space-y-3" disabled={readOnly}>
                            <legend className="mb-2 text-label-lg font-semibold">
                                Opsi formulir
                            </legend>
                            <OptionToggle
                                label="Alokasi Waktu"
                                description="Isian informatif di samping nilai; tidak masuk hitungan."
                                checked={editor.data.uses_time_allocation}
                                onChange={(checked) =>
                                    editor.setData(
                                        'uses_time_allocation',
                                        checked,
                                    )
                                }
                            />
                            <OptionToggle
                                label="Kehadiran"
                                description="Sakit, izin, dan tanpa keterangan per siswa."
                                checked={editor.data.has_attendance}
                                onChange={(checked) =>
                                    editor.setData('has_attendance', checked)
                                }
                            />
                            <OptionToggle
                                label="Catatan"
                                description="Catatan pembimbing industri per siswa."
                                checked={editor.data.has_notes}
                                onChange={(checked) =>
                                    editor.setData('has_notes', checked)
                                }
                            />
                        </fieldset>

                        <div className="space-y-3">
                            <div className="flex items-center justify-between gap-2">
                                <h3 className="text-label-lg font-semibold">
                                    Struktur formulir
                                </h3>
                                <p className="text-body-sm text-muted-foreground">
                                    Bagian → Butir
                                </p>
                            </div>

                            <FormStructureEditor
                                sections={editor.data.sections}
                                disabled={readOnly}
                                errorFor={errorFor}
                                onChange={(sections) =>
                                    editor.setData('sections', sections)
                                }
                            />
                            <InputError message={errors.sections} />
                        </div>

                        {!readOnly && (
                            <div className="flex justify-end border-t pt-4">
                                <Button
                                    type="button"
                                    onClick={submit}
                                    disabled={editor.processing}
                                >
                                    {editor.processing && <Spinner />}
                                    {copy.penilaian.save}
                                </Button>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Card className="hidden self-start xl:block">
                <CardHeader>
                    <CardTitle>{copy.penilaian.preview}</CardTitle>
                </CardHeader>
                <CardContent>
                    <FormPreview
                        form={{
                            title: editor.data.title,
                            major_name: majorName,
                            uses_time_allocation:
                                editor.data.uses_time_allocation,
                            has_attendance: editor.data.has_attendance,
                            has_notes: editor.data.has_notes,
                            sections: editor.data.sections,
                        }}
                    />
                </CardContent>
            </Card>
        </div>
    );
}

function OptionToggle({
    label,
    description,
    checked,
    onChange,
}: {
    label: string;
    description: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
}) {
    return (
        <label className="flex items-start gap-3 rounded-lg border p-3">
            <Checkbox
                checked={checked}
                onCheckedChange={(value) => onChange(value === true)}
                className="mt-0.5"
            />
            <span>
                <span className="block text-label-md">{label}</span>
                <span className="block text-body-sm text-muted-foreground">
                    {description}
                </span>
            </span>
        </label>
    );
}

function CreateFormDialog({
    majors,
    years,
}: {
    majors: MajorOption[];
    years: YearOption[];
}) {
    const [open, setOpen] = useState(false);

    const editor = useForm<FormPayload>({
        major_id: majors[0]?.id ?? 0,
        academic_year_id:
            years.find((year) => year.is_current)?.id ?? years[0]?.id ?? 0,
        title: 'Formulir Penilaian Prakerin',
        assessor_type: 'industry',
        uses_time_allocation: false,
        has_attendance: false,
        has_notes: false,
        sections: [emptySection(0)],
    });

    useEffect(() => {
        if (open) {
            editor.reset();
            editor.clearErrors();
        }
        // Reset only when the dialog opens; `editor` is stable per render.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    const errors = editor.errors as Record<string, string | undefined>;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button" size="sm" variant="outline">
                    <FilePlus2 aria-hidden /> {copy.penilaian.create}
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{copy.penilaian.create}</DialogTitle>
                    <DialogDescription>
                        Formulir kosong dimulai dengan satu bagian. Template
                        sekolah dapat diduplikasi dari editor.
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
                    <div className="grid gap-1">
                        <label className="text-body-sm" htmlFor="new-title">
                            Judul formulir
                        </label>
                        <Input
                            id="new-title"
                            value={editor.data.title}
                            aria-invalid={Boolean(errors.title)}
                            onChange={(event) =>
                                editor.setData('title', event.target.value)
                            }
                        />
                        <InputError message={errors.title} />
                    </div>

                    <div className="grid gap-1">
                        <label className="text-body-sm" htmlFor="new-major">
                            Jurusan
                        </label>
                        <select
                            id="new-major"
                            className={selectClass}
                            value={editor.data.major_id}
                            onChange={(event) =>
                                editor.setData(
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
                        <label className="text-body-sm" htmlFor="new-year">
                            Periode
                        </label>
                        <select
                            id="new-year"
                            className={selectClass}
                            value={editor.data.academic_year_id}
                            onChange={(event) =>
                                editor.setData(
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

                    <div className="grid gap-1">
                        <label className="text-body-sm" htmlFor="new-assessor">
                            Penilai
                        </label>
                        <select
                            id="new-assessor"
                            className={selectClass}
                            value={editor.data.assessor_type}
                            onChange={(event) =>
                                editor.setData(
                                    'assessor_type',
                                    event.target.value as AssessorType,
                                )
                            }
                        >
                            <option value="industry">
                                Pembimbing industri
                            </option>
                            <option value="defense">Penguji sidang</option>
                        </select>
                        <InputError message={errors.assessor_type} />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button type="submit" disabled={editor.processing}>
                            {editor.processing && <Spinner />}
                            {copy.penilaian.create}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function DuplicateFormDialog({
    form,
    majors,
    years,
}: {
    form: AssessmentForm;
    majors: MajorOption[];
    years: YearOption[];
}) {
    const [open, setOpen] = useState(false);

    const defaultYear =
        form.academic_year_id ??
        years.find((year) => year.is_current)?.id ??
        years[0]?.id ??
        0;

    const duplication = useForm({
        major_id: form.major_id,
        academic_year_id: defaultYear,
        title: `${form.title} (salinan)`,
    });

    const errors = duplication.errors as Record<string, string | undefined>;

    useEffect(() => {
        if (!open) {
            return;
        }

        duplication.setData({
            major_id: form.major_id,
            academic_year_id: defaultYear,
            title: `${form.title} (salinan)`,
        });
        duplication.clearErrors();
        // Reset only when the dialog opens.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button" variant="outline">
                    <Copy aria-hidden /> {copy.penilaian.duplicate}
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{copy.penilaian.duplicate}</DialogTitle>
                    <DialogDescription>
                        Salinan selalu dapat diubah dan tidak memengaruhi
                        formulir asal.
                    </DialogDescription>
                </DialogHeader>

                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        duplication.post(duplicate.url(form.id), {
                            preserveScroll: true,
                            onSuccess: () => setOpen(false),
                        });
                    }}
                >
                    <div className="grid gap-1">
                        <label className="text-body-sm" htmlFor="copy-title">
                            Judul salinan
                        </label>
                        <Input
                            id="copy-title"
                            value={duplication.data.title}
                            aria-invalid={Boolean(errors.title)}
                            onChange={(event) =>
                                duplication.setData('title', event.target.value)
                            }
                        />
                        <InputError message={errors.title} />
                    </div>

                    <div className="grid gap-1">
                        <label className="text-body-sm" htmlFor="copy-major">
                            Jurusan tujuan
                        </label>
                        <select
                            id="copy-major"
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
                        <label className="text-body-sm" htmlFor="copy-year">
                            Periode tujuan
                        </label>
                        <select
                            id="copy-year"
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
                            {copy.penilaian.duplicate}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
