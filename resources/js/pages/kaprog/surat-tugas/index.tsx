import { Head, useForm } from '@inertiajs/react';
import { CalendarClock, Download, FilePlus2 } from 'lucide-react';
import { useState } from 'react';
import { DataList, type DataColumn } from '@/components/data-list';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { formatDate } from '@/lib/datetime';
import { store as storeVisitation } from '@/routes/visitation';
import type {
    SupervisorLetter,
    VisitationCompany,
    VisitationLetter,
    VisitationTeacherOption,
} from '@/types/supervision';

type Letter = SupervisorLetter | VisitationLetter;

function addDays(date: string, days: number): string {
    if (date === '') {
        return '';
    }

    const value = new Date(date);
    value.setDate(value.getDate() + Math.max(0, days - 1));

    return value.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function VisitationIssueForm({
    companies,
    teachers,
    validityDays,
}: {
    companies: VisitationCompany[];
    teachers: VisitationTeacherOption[];
    validityDays: number;
}) {
    const form = useForm({
        company_period_id: 0,
        teacher_user_id: 0,
        start_date: '',
    });

    const filtered = teachers.filter(
        (option) => option.company_period_id === form.data.company_period_id,
    );

    const submit = (): void => {
        form.post(storeVisitation.url(), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <Card className="gap-3 py-4">
            <CardHeader className="px-4">
                <CardTitle className="flex items-center gap-2 text-base">
                    <FilePlus2 className="size-4" aria-hidden />
                    {copy.visitasi.issue}
                </CardTitle>
            </CardHeader>
            <CardContent className="grid gap-3 px-4">
                <div className="grid gap-2 sm:grid-cols-2">
                    <div className="grid gap-1">
                        <label
                            className="text-label-lg"
                            htmlFor="visit-company"
                        >
                            Perusahaan
                        </label>
                        <select
                            id="visit-company"
                            className="h-10 rounded-md border border-input bg-background px-3 text-body-sm"
                            value={form.data.company_period_id}
                            onChange={(event) => {
                                form.setData(
                                    'company_period_id',
                                    Number(event.target.value),
                                );
                                form.setData('teacher_user_id', 0);
                            }}
                        >
                            <option value={0}>Pilih perusahaan</option>
                            {companies.map((company) => (
                                <option key={company.id} value={company.id}>
                                    {company.name}
                                </option>
                            ))}
                        </select>
                        <InputError message={form.errors.company_period_id} />
                    </div>

                    <div className="grid gap-1">
                        <label
                            className="text-label-lg"
                            htmlFor="visit-teacher"
                        >
                            Guru pembimbing
                        </label>
                        <select
                            id="visit-teacher"
                            className="h-10 rounded-md border border-input bg-background px-3 text-body-sm"
                            value={form.data.teacher_user_id}
                            onChange={(event) =>
                                form.setData(
                                    'teacher_user_id',
                                    Number(event.target.value),
                                )
                            }
                            disabled={form.data.company_period_id === 0}
                        >
                            <option value={0}>Pilih guru</option>
                            {filtered.map((option) => (
                                <option
                                    key={option.teacher.id}
                                    value={option.teacher.id}
                                >
                                    {option.teacher.name}
                                </option>
                            ))}
                        </select>
                        <InputError message={form.errors.teacher_user_id} />
                    </div>
                </div>

                <div className="grid gap-1">
                    <label className="text-label-lg" htmlFor="visit-start">
                        Tanggal mulai visitasi
                    </label>
                    <Input
                        id="visit-start"
                        type="date"
                        value={form.data.start_date}
                        onChange={(event) =>
                            form.setData('start_date', event.target.value)
                        }
                    />
                    <InputError message={form.errors.start_date} />
                    {form.data.start_date !== '' && (
                        <p className="flex items-center gap-2 text-body-sm text-muted-foreground">
                            <CalendarClock className="size-4" aria-hidden />
                            Berlaku sampai{' '}
                            {addDays(form.data.start_date, validityDays)} 23.59
                            WIB.
                        </p>
                    )}
                </div>

                <Button
                    type="button"
                    onClick={submit}
                    disabled={
                        form.processing ||
                        form.data.company_period_id === 0 ||
                        form.data.teacher_user_id === 0 ||
                        form.data.start_date === ''
                    }
                >
                    {form.processing && <Spinner />} {copy.visitasi.issue}
                </Button>
            </CardContent>
        </Card>
    );
}

function LetterDetailDialog({
    letter,
    kind,
    open,
    onOpenChange,
}: {
    letter: Letter | null;
    kind: 'pembimbing' | 'visitasi';
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    if (letter === null) {
        return null;
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{letter.number}</DialogTitle>
                    <DialogDescription>
                        {kind === 'pembimbing'
                            ? 'Surat tugas pembimbing'
                            : copy.visitasi.title}
                    </DialogDescription>
                </DialogHeader>

                <div className="space-y-4">
                    <div className="grid gap-1 text-body-sm">
                        <p>
                            <span className="text-muted-foreground">
                                Perusahaan:{' '}
                            </span>
                            {letter.company?.name ?? '-'}
                        </p>
                        <p>
                            <span className="text-muted-foreground">
                                Guru:{' '}
                            </span>
                            {letter.supervisor?.name ?? '-'}
                        </p>
                        <p>
                            <span className="text-muted-foreground">
                                Diterbitkan:{' '}
                            </span>
                            {formatDate(letter.issued_at)}
                        </p>
                        {letter.valid_until && (
                            <p>
                                <span className="text-muted-foreground">
                                    Berlaku sampai:{' '}
                                </span>
                                {formatDate(letter.valid_until)}
                            </p>
                        )}
                        <p className="flex items-center gap-2">
                            <span className="text-muted-foreground">
                                Status:
                            </span>
                            <StatusBadge status={letter.status} />
                        </p>
                    </div>

                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-left text-body-sm">
                            <thead className="bg-muted/50 text-label-sm text-muted-foreground">
                                <tr>
                                    <th className="p-2 font-semibold">Nama</th>
                                    <th className="p-2 font-semibold">NIS</th>
                                    <th className="p-2 font-semibold">Kelas</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {letter.members.map((member) => (
                                    <tr key={member.nis}>
                                        <td className="p-2">{member.name}</td>
                                        <td className="data-tabular p-2">
                                            {member.nis}
                                        </td>
                                        <td className="p-2">
                                            {member.classroom}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {'documents' in letter && letter.documents.length > 0 && (
                        <div className="space-y-1">
                            <p className="text-label-lg">Dokumentasi</p>
                            <ul className="space-y-1">
                                {letter.documents.map((document) => (
                                    <li key={document.id}>
                                        <a
                                            href={document.url}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="text-body-sm text-primary underline"
                                        >
                                            Dokumentasi{' '}
                                            {formatDate(document.uploaded_at)}
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    <Button asChild>
                        <a href={letter.download_url}>
                            <Download className="size-4" aria-hidden />
                            Unduh PDF
                        </a>
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}

export default function KaprogSuratTugasIndex({
    letters,
    visitations,
    visitation_companies,
    visitation_teachers,
    visit_validity_days,
}: {
    letters: SupervisorLetter[];
    visitations: VisitationLetter[];
    visitation_companies: VisitationCompany[];
    visitation_teachers: VisitationTeacherOption[];
    visit_validity_days: number;
}) {
    const [selected, setSelected] = useState<{
        letter: Letter;
        kind: 'pembimbing' | 'visitasi';
    } | null>(null);
    const [open, setOpen] = useState(false);

    const openDetail = (letter: Letter, kind: 'pembimbing' | 'visitasi') => {
        setSelected({ letter, kind });
        setOpen(true);
    };

    const supervisorColumns: DataColumn<SupervisorLetter>[] = [
        {
            key: 'number',
            label: 'Nomor',
            render: (row) => <span className="font-medium">{row.number}</span>,
        },
        {
            key: 'company',
            label: 'Perusahaan',
            render: (row) => row.company?.name ?? '-',
        },
        {
            key: 'supervisor',
            label: 'Guru',
            render: (row) => row.supervisor?.name ?? '-',
        },
        {
            key: 'members',
            label: 'Siswa',
            render: (row) => (
                <span className="data-tabular">{row.members.length} siswa</span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => <StatusBadge status={row.status} />,
        },
    ];

    const visitationColumns: DataColumn<VisitationLetter>[] = [
        {
            key: 'number',
            label: 'Nomor',
            render: (row) => <span className="font-medium">{row.number}</span>,
        },
        {
            key: 'company',
            label: 'Perusahaan',
            render: (row) => row.company?.name ?? '-',
        },
        {
            key: 'supervisor',
            label: 'Guru',
            render: (row) => row.supervisor?.name ?? '-',
        },
        {
            key: 'valid',
            label: 'Berlaku sampai',
            render: (row) =>
                row.valid_until === null ? '-' : formatDate(row.valid_until),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => <StatusBadge status={row.status} />,
        },
    ];

    return (
        <>
            <Head title={copy.nav.suratTugas} />

            <div className="space-y-8">
                <Heading
                    title={copy.nav.suratTugas}
                    description="Surat tugas pembimbing dan visitasi."
                />

                <section className="space-y-3">
                    <h2 className="text-headline-sm">Surat tugas pembimbing</h2>
                    <DataList
                        items={letters}
                        columns={supervisorColumns}
                        actions={(row) => (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => openDetail(row, 'pembimbing')}
                            >
                                Detail
                            </Button>
                        )}
                        empty="Belum ada surat tugas pembimbing."
                    />
                </section>

                <section className="space-y-3">
                    <h2 className="text-headline-sm">{copy.visitasi.title}</h2>
                    <VisitationIssueForm
                        companies={visitation_companies}
                        teachers={visitation_teachers}
                        validityDays={visit_validity_days}
                    />

                    {visitations.length === 0 ? (
                        <EmptyState>Belum ada surat tugas visitasi.</EmptyState>
                    ) : (
                        <DataList
                            items={visitations}
                            columns={visitationColumns}
                            actions={(row) => (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => openDetail(row, 'visitasi')}
                                >
                                    Detail
                                </Button>
                            )}
                            empty="Belum ada surat tugas visitasi."
                        />
                    )}
                </section>
            </div>

            <LetterDetailDialog
                letter={selected?.letter ?? null}
                kind={selected?.kind ?? 'pembimbing'}
                open={open}
                onOpenChange={setOpen}
            />
        </>
    );
}

KaprogSuratTugasIndex.layout = {
    breadcrumbs: [{ title: copy.nav.suratTugas, href: '/surat-tugas' }],
};
