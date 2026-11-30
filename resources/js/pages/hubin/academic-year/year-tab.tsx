import { Form, router, usePage } from '@inertiajs/react';
import { Lock, LockOpen, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import AlertError from '@/components/alert-error';
import { DataList, type DataColumn } from '@/components/data-list';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { destroy, lock, store, update } from '@/routes/academic-years';

export type AcademicYear = {
    id: number;
    code: string;
    name: string;
    starts_on: string;
    ends_on: string;
    is_locked: boolean;
    is_current: boolean;
    classrooms_count?: number;
};

function formatDate(value: string): string {
    const [year, month, day] = value.split('-').map(Number);

    return new Date(year, month - 1, day).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}

function PeriodDialog({ year }: { year?: AcademicYear }) {
    const [open, setOpen] = useState(false);
    const action = year ? update.form(year.id) : store.form();

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                {year ? (
                    <Button variant="ghost" size="sm">
                        <Pencil /> Ubah
                    </Button>
                ) : (
                    <Button>
                        <Plus /> Tambah periode
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {year ? 'Ubah periode' : 'Tambah periode'}
                    </DialogTitle>
                    <DialogDescription>
                        Satu tahun ajaran adalah satu periode PKL. Tanggal
                        rencana dipakai pada surat dan formulir.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={year?.id ?? 'baru'}
                    {...action}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="year-code">Kode</Label>
                                    <Input
                                        id="year-code"
                                        name="code"
                                        maxLength={20}
                                        defaultValue={year?.code ?? ''}
                                        placeholder="2026/2027"
                                        required
                                    />
                                    <InputError message={errors.code} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="year-name">Nama</Label>
                                    <Input
                                        id="year-name"
                                        name="name"
                                        maxLength={50}
                                        defaultValue={year?.name ?? ''}
                                        placeholder="Tahun Ajaran 2026/2027"
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="year-starts">
                                        Mulai PKL
                                    </Label>
                                    <Input
                                        id="year-starts"
                                        name="starts_on"
                                        type="date"
                                        defaultValue={year?.starts_on ?? ''}
                                        required
                                    />
                                    <InputError message={errors.starts_on} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="year-ends">
                                        Selesai PKL
                                    </Label>
                                    <Input
                                        id="year-ends"
                                        name="ends_on"
                                        type="date"
                                        defaultValue={year?.ends_on ?? ''}
                                        required
                                    />
                                    <InputError message={errors.ends_on} />
                                </div>
                            </div>

                            <label className="flex min-h-touch items-center gap-3 text-body-sm">
                                <input
                                    type="hidden"
                                    name="is_current"
                                    value="0"
                                />
                                <Checkbox
                                    name="is_current"
                                    value="1"
                                    defaultChecked={year?.is_current ?? true}
                                />
                                Jadikan tahun ajaran berjalan
                            </label>

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />} Simpan
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function LockDialog({ year }: { year: AcademicYear }) {
    const [open, setOpen] = useState(false);
    const next = !year.is_locked;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    {year.is_locked ? <LockOpen /> : <Lock />}
                    {year.is_locked ? 'Buka' : 'Kunci'}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {year.is_locked
                            ? 'Buka kunci periode?'
                            : 'Kunci periode?'}
                    </DialogTitle>
                    <DialogDescription>
                        {year.is_locked
                            ? 'Pengajuan baru untuk periode ini dapat dibuat lagi.'
                            : 'Pengajuan baru untuk periode ini ditolak. Pengajuan yang sudah berjalan tidak berubah.'}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" onClick={() => setOpen(false)}>
                        Batal
                    </Button>
                    <Button
                        onClick={() =>
                            router.patch(
                                lock.url(year.id),
                                { is_locked: next },
                                {
                                    preserveScroll: true,
                                    onSuccess: () => setOpen(false),
                                },
                            )
                        }
                    >
                        {year.is_locked ? 'Buka kunci' : 'Kunci periode'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function DeleteDialog({ year }: { year: AcademicYear }) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="destructive" size="sm">
                    <Trash2 /> Hapus
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Hapus periode?</DialogTitle>
                    <DialogDescription>
                        {year.name} dihapus permanen. Periode yang masih punya
                        kelas, siswa, atau surat tidak dapat dihapus.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" onClick={() => setOpen(false)}>
                        Batal
                    </Button>
                    <Button
                        variant="destructive"
                        onClick={() =>
                            router.delete(destroy.url(year.id), {
                                preserveScroll: true,
                                onSuccess: () => setOpen(false),
                            })
                        }
                    >
                        Hapus periode
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

export function YearTab({ years }: { years: AcademicYear[] }) {
    const { errors } = usePage().props;

    const columns: DataColumn<AcademicYear>[] = [
        {
            key: 'name',
            label: 'Periode',
            render: (year) => (
                <div className="space-y-0.5">
                    <p className="font-medium">{year.name}</p>
                    <p className="data-tabular text-body-sm text-muted-foreground">
                        {year.code}
                    </p>
                </div>
            ),
        },
        {
            key: 'dates',
            label: 'Rencana PKL',
            render: (year) =>
                `${formatDate(year.starts_on)} – ${formatDate(year.ends_on)}`,
        },
        {
            key: 'classes',
            label: 'Kelas',
            render: (year) => (
                <span className="data-tabular">
                    {year.classrooms_count ?? 0}
                </span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (year) => (
                <div className="flex flex-wrap gap-1.5">
                    {year.is_current && <Badge>Berjalan</Badge>}
                    {year.is_locked && (
                        <Badge variant="outline">
                            <Lock /> Terkunci
                        </Badge>
                    )}
                    {!year.is_current && !year.is_locked && (
                        <Badge variant="secondary">Arsip</Badge>
                    )}
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-4">
            {errors.period && (
                <AlertError
                    title="Periode tidak dapat dihapus"
                    errors={[errors.period]}
                />
            )}

            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="max-w-prose text-body-sm text-muted-foreground">
                    Hanya satu tahun ajaran yang berjalan. Kunci periode hanya
                    menolak pengajuan baru.
                </p>
                <PeriodDialog />
            </div>

            <DataList
                items={years}
                columns={columns}
                actions={(year) => (
                    <div className="flex flex-wrap justify-end gap-2">
                        <PeriodDialog year={year} />
                        <LockDialog year={year} />
                        <DeleteDialog year={year} />
                    </div>
                )}
                empty="Belum ada periode. Tambahkan tahun ajaran pertama."
            />
        </div>
    );
}
