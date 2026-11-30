import { Form } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { DataList, type DataColumn } from '@/components/data-list';
import InputError from '@/components/input-error';
import { ListSearch } from '@/components/list-search';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import {
    store as storeExaminer,
    update as updateExaminer,
} from '@/routes/master-data/examiners';

export type Examiner = {
    id: number;
    full_name: string;
    organization: string | null;
    email: string;
    phone: string | null;
    email_verified_at: string | null;
    is_active: boolean;
};

function ExaminerDialog({ examiner }: { examiner?: Examiner }) {
    const [open, setOpen] = useState(false);
    const action = examiner
        ? updateExaminer.form(examiner.id)
        : storeExaminer.form();

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                {examiner ? (
                    <Button variant="ghost" size="sm">
                        <Pencil /> Ubah
                    </Button>
                ) : (
                    <Button>
                        <Plus /> Tambah penguji
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {examiner ? 'Ubah penguji' : 'Tambah penguji'}
                    </DialogTitle>
                    <DialogDescription>
                        Penguji eksternal dipakai saat menjadwalkan sidang.
                        Tidak terikat ke perusahaan, jadi tidak punya peran
                        signer.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={examiner?.id ?? 'baru'}
                    {...action}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="examiner-name">
                                    Nama lengkap
                                </Label>
                                <Input
                                    id="examiner-name"
                                    name="full_name"
                                    maxLength={150}
                                    defaultValue={examiner?.full_name ?? ''}
                                    required
                                />
                                <InputError message={errors.full_name} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="examiner-email">
                                        Email
                                    </Label>
                                    <Input
                                        id="examiner-email"
                                        name="email"
                                        type="email"
                                        maxLength={254}
                                        defaultValue={examiner?.email ?? ''}
                                        required
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="examiner-phone">
                                        Telepon
                                    </Label>
                                    <Input
                                        id="examiner-phone"
                                        name="phone"
                                        maxLength={40}
                                        defaultValue={examiner?.phone ?? ''}
                                    />
                                    <InputError message={errors.phone} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="examiner-organization">
                                    Instansi
                                </Label>
                                <Input
                                    id="examiner-organization"
                                    name="organization"
                                    maxLength={180}
                                    defaultValue={examiner?.organization ?? ''}
                                />
                                <InputError message={errors.organization} />
                            </div>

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

export function ExaminersTab({ examiners }: { examiners: Examiner[] }) {
    const [search, setSearch] = useState('');
    const query = search.trim().toLowerCase();

    const visible = examiners.filter((examiner) =>
        [examiner.full_name, examiner.email, examiner.organization]
            .map((part) => (part ?? '').toLowerCase())
            .some((part) => part.includes(query)),
    );

    const columns: DataColumn<Examiner>[] = [
        {
            key: 'name',
            label: 'Penguji',
            render: (examiner) => (
                <span className="font-medium">{examiner.full_name}</span>
            ),
        },
        {
            key: 'organization',
            label: 'Instansi',
            render: (examiner) => examiner.organization ?? '—',
        },
        {
            key: 'email',
            label: 'Email',
            render: (examiner) => (
                <span className="break-all">{examiner.email}</span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (examiner) => (
                <Badge variant={examiner.is_active ? 'secondary' : 'outline'}>
                    {examiner.is_active ? 'Aktif' : 'Nonaktif'}
                </Badge>
            ),
        },
    ];

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="max-w-prose text-body-sm text-muted-foreground">
                    Penguji eksternal untuk sidang. Data ini muncul di pemilih
                    penguji saat menjadwalkan.
                </p>
                <ExaminerDialog />
            </div>

            <ListSearch
                value={search}
                onValueChange={setSearch}
                placeholder="Cari nama, instansi, atau email penguji"
            />

            <DataList
                items={visible}
                columns={columns}
                actions={(examiner) => <ExaminerDialog examiner={examiner} />}
                empty="Belum ada penguji yang cocok."
            />
        </div>
    );
}
