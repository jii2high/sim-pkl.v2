import { Link, useForm } from '@inertiajs/react';
import { Copy, Eye, FilePlus2, Lock, Pencil, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { DataList, type DataColumn } from '@/components/data-list';
import InputError from '@/components/input-error';
import { RowActions } from '@/components/row-actions';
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
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import {
    destroy as destroyForm,
    duplicate,
    edit as editForm,
    preview as previewForm,
    store,
    update,
} from '@/routes/assessment/forms';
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

function FormStatus({ form }: { form: AssessmentForm }) {
    const drafts =
        !form.is_template &&
        form.locked_at === null &&
        (form.submissions_count ?? 0) === 0;

    return (
        <div className="flex flex-wrap gap-1">
            {form.is_template && <Badge variant="outline">Template</Badge>}
            {form.locked_at !== null && (
                <Badge variant="outline">
                    <Lock aria-hidden /> Terkunci
                </Badge>
            )}
            {(form.submissions_count ?? 0) > 0 && (
                <Badge variant="outline">{form.submissions_count} nilai</Badge>
            )}
            {drafts && <Badge variant="outline">Draf</Badge>}
        </div>
    );
}

function FormAddOns({ form }: { form: AssessmentForm }) {
    const items = [
        form.uses_time_allocation ? 'Alokasi Waktu' : null,
        form.has_attendance ? 'Kehadiran' : null,
        form.has_notes ? 'Catatan' : null,
    ].filter((item): item is string => item !== null);

    if (items.length === 0) {
        return <span className="text-muted-foreground">—</span>;
    }

    return (
        <div className="flex flex-wrap gap-1">
            {items.map((item) => (
                <Badge key={item} variant="outline">
                    {item}
                </Badge>
            ))}
        </div>
    );
}

function DeleteFormDialog({
    form,
    open,
    onOpenChange,
}: {
    form: AssessmentForm;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const deletion = useForm({});
    const errors = deletion.errors as Record<string, string | undefined>;

    const submit = (): void => {
        deletion.delete(destroyForm.url(form.id), {
            preserveScroll: true,
            onSuccess: () => onOpenChange(false),
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Hapus formulir?</DialogTitle>
                    <DialogDescription>
                        Formulir “{form.title}” akan dihapus permanen. Tindakan
                        ini tidak dapat dibatalkan.
                    </DialogDescription>
                </DialogHeader>

                <InputError message={errors.form} />

                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => onOpenChange(false)}
                        disabled={deletion.processing}
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        onClick={submit}
                        disabled={deletion.processing}
                    >
                        {deletion.processing && <Spinner />} Hapus formulir
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function FormRowActions({
    form,
    majors,
    years,
}: {
    form: AssessmentForm;
    majors: MajorOption[];
    years: YearOption[];
}) {
    const [duplicateOpen, setDuplicateOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const readOnly = form.is_template || form.locked_at !== null;
    const cannotDelete = readOnly || (form.submissions_count ?? 0) > 0;

    return (
        <>
            <RowActions label={`Aksi ${form.title}`}>
                <DropdownMenuItem asChild>
                    <a
                        href={previewForm.url(form.id)}
                        target="_blank"
                        rel="noreferrer"
                    >
                        <Eye aria-hidden /> Lihat
                    </a>
                </DropdownMenuItem>

                <DropdownMenuItem onSelect={() => setDuplicateOpen(true)}>
                    <Copy aria-hidden /> Duplikat
                </DropdownMenuItem>

                <DropdownMenuItem asChild disabled={readOnly}>
                    {readOnly ? (
                        <span>
                            <Pencil aria-hidden /> Edit
                        </span>
                    ) : (
                        <Link href={editForm.url(form.id)}>
                            <Pencil aria-hidden /> Edit
                        </Link>
                    )}
                </DropdownMenuItem>

                <DropdownMenuItem
                    variant="destructive"
                    disabled={cannotDelete}
                    onSelect={() => setDeleteOpen(true)}
                >
                    <Trash2 aria-hidden /> Hapus
                </DropdownMenuItem>
            </RowActions>

            {duplicateOpen && (
                <DuplicateFormDialog
                    form={form}
                    majors={majors}
                    years={years}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDuplicateOpen(false);
                        }
                    }}
                />
            )}

            {deleteOpen && (
                <DeleteFormDialog
                    form={form}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDeleteOpen(false);
                        }
                    }}
                />
            )}
        </>
    );
}

export function FormEditorTab({
    forms,
    majors,
    years,
}: {
    forms: AssessmentForm[];
    majors: MajorOption[];
    years: YearOption[];
}) {
    const columns: DataColumn<AssessmentForm>[] = [
        {
            key: 'title',
            label: 'Judul',
            render: (form) => (
                <div className="space-y-0.5">
                    <p className="font-medium">{form.title}</p>
                    <p className="text-label-sm text-muted-foreground">
                        {form.major_name} · {locationLabel(form)}
                    </p>
                </div>
            ),
        },
        {
            key: 'assessor',
            label: 'Asesor',
            render: (form) => assessorLabel(form.assessor_type),
        },
        {
            key: 'addons',
            label: 'Add-on',
            render: (form) => <FormAddOns form={form} />,
        },
        {
            key: 'status',
            label: 'Status',
            render: (form) => <FormStatus form={form} />,
        },
    ];

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="space-y-0.5">
                    <h2 className="text-headline-sm">
                        {copy.penilaian.selectForm}
                    </h2>
                    <p className="text-body-sm text-muted-foreground">
                        Kelola formulir penilaian jurusanmu.
                    </p>
                </div>
                <CreateFormDialog majors={majors} years={years} />
            </div>

            <DataList
                items={forms}
                columns={columns}
                actions={(form) => (
                    <FormRowActions form={form} majors={majors} years={years} />
                )}
                empty={copy.penilaian.noForms}
            />
        </div>
    );
}

export function FormEditor({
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
                                    trigger={
                                        <Button type="button" variant="outline">
                                            <Copy aria-hidden />{' '}
                                            {copy.penilaian.duplicate}
                                        </Button>
                                    }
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
                            Jenis formulir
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
                            <option value="industry">Penilaian industri</option>
                            <option value="defense">Sidang</option>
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

export function DuplicateFormDialog({
    form,
    majors,
    years,
    trigger,
    open: controlledOpen,
    onOpenChange,
}: {
    form: AssessmentForm;
    majors: MajorOption[];
    years: YearOption[];
    trigger?: React.ReactNode;
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
}) {
    const [internalOpen, setInternalOpen] = useState(false);
    const open = controlledOpen ?? internalOpen;
    const setOpen = onOpenChange ?? setInternalOpen;

    const defaultYear =
        form.academic_year_id ??
        years.find((year) => year.is_current)?.id ??
        years[0]?.id ??
        0;

    const duplication = useForm({
        major_id: form.major_id,
        academic_year_id: defaultYear,
        title: `${form.title} - Copy`,
    });

    const errors = duplication.errors as Record<string, string | undefined>;

    useEffect(() => {
        if (!open) {
            return;
        }

        duplication.setData({
            major_id: form.major_id,
            academic_year_id: defaultYear,
            title: `${form.title} - Copy`,
        });
        duplication.clearErrors();
        // Reset only when the dialog opens.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            {trigger !== undefined && (
                <DialogTrigger asChild>{trigger}</DialogTrigger>
            )}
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
