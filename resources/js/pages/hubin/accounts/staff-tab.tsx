import { Form, router } from '@inertiajs/react';
import { Mail, Pencil, Plus, Power, PowerOff } from 'lucide-react';
import { useMemo, useState } from 'react';
import { DataList, type DataColumn } from '@/components/data-list';
import InputError from '@/components/input-error';
import { ListSearch } from '@/components/list-search';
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
import { copy } from '@/copy';
import { invite, status, store, update } from '@/routes/accounts/staff';

export type Staff = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    has_password: boolean;
    nip: string | null;
    rank_title: string | null;
    roles: string[];
};

/** Roles that can be granted from the account form (K3). */
const assignableRoles = ['hubin', 'kepala_sekolah', 'guru_pembimbing'] as const;

const roleLabels: Record<string, string> = {
    hubin: copy.roles.hubin,
    kepala_sekolah: copy.roles.kepala_sekolah,
    guru_pembimbing: copy.roles.guru_pembimbing,
};

function StaffDialog({ staff }: { staff?: Staff }) {
    const [open, setOpen] = useState(false);
    const action = staff ? update.form(staff.id) : store.form();

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                {staff ? (
                    <Button variant="ghost" size="sm">
                        <Pencil /> Ubah
                    </Button>
                ) : (
                    <Button>
                        <Plus /> Tambah staf
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent className="max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {staff ? 'Ubah akun staf' : 'Tambah akun staf'}
                    </DialogTitle>
                    <DialogDescription>
                        Peran menentukan menu yang muncul. Penugasan wali kelas
                        atau kaprog diatur di Master Data.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={staff?.id ?? 'baru'}
                    {...action}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="t-name">Nama lengkap</Label>
                                <Input
                                    id="t-name"
                                    name="name"
                                    maxLength={150}
                                    defaultValue={staff?.name ?? ''}
                                    required
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="t-email">Email sekolah</Label>
                                <Input
                                    id="t-email"
                                    name="email"
                                    type="email"
                                    defaultValue={staff?.email ?? ''}
                                    placeholder="nama.depan@smkn1kotabekasi.sch.id"
                                    required
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="t-nip">NIP</Label>
                                    <Input
                                        id="t-nip"
                                        name="nip"
                                        maxLength={30}
                                        defaultValue={staff?.nip ?? ''}
                                    />
                                    <InputError message={errors.nip} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="t-rank">Pangkat</Label>
                                    <Input
                                        id="t-rank"
                                        name="rank_title"
                                        maxLength={80}
                                        defaultValue={staff?.rank_title ?? ''}
                                    />
                                    <InputError message={errors.rank_title} />
                                </div>
                            </div>

                            <fieldset className="grid gap-2">
                                <legend className="text-label-md font-medium">
                                    Peran
                                </legend>
                                <div className="grid gap-2">
                                    {assignableRoles.map((role) => (
                                        <label
                                            key={role}
                                            className="flex min-h-touch items-center gap-3 text-body-sm"
                                        >
                                            <Checkbox
                                                name="roles[]"
                                                value={role}
                                                defaultChecked={staff?.roles.includes(
                                                    role,
                                                )}
                                            />
                                            {roleLabels[role]}
                                        </label>
                                    ))}
                                </div>
                                <InputError message={errors.roles} />
                            </fieldset>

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

function StatusDialog({ staff }: { staff: Staff }) {
    const [open, setOpen] = useState(false);
    const next = !staff.is_active;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    {staff.is_active ? <PowerOff /> : <Power />}
                    {staff.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {next ? 'Aktifkan akun?' : 'Nonaktifkan akun?'}
                    </DialogTitle>
                    <DialogDescription>
                        {next
                            ? 'Akun dapat masuk kembali setelah diaktifkan.'
                            : 'Sesi yang berjalan berakhir dan akun tidak bisa masuk sampai diaktifkan lagi.'}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button variant="outline" onClick={() => setOpen(false)}>
                        Batal
                    </Button>
                    <Button
                        variant={next ? 'default' : 'destructive'}
                        onClick={() =>
                            router.patch(
                                status.url(staff.id),
                                { is_active: next },
                                {
                                    preserveScroll: true,
                                    onSuccess: () => setOpen(false),
                                },
                            )
                        }
                    >
                        {next ? 'Aktifkan' : 'Nonaktifkan'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

export function StaffTab({ staff }: { staff: Staff[] }) {
    const [search, setSearch] = useState('');

    const filtered = useMemo(() => {
        const term = search.trim().toLowerCase();

        if (term === '') {
            return staff;
        }

        return staff.filter(
            (member) =>
                member.name.toLowerCase().includes(term) ||
                member.email.toLowerCase().includes(term) ||
                (member.nip ?? '').includes(term),
        );
    }, [staff, search]);

    const columns: DataColumn<Staff>[] = [
        {
            key: 'name',
            label: 'Nama',
            render: (member) => (
                <div className="space-y-0.5">
                    <p className="font-medium">{member.name}</p>
                    <p className="data-tabular text-body-sm text-muted-foreground">
                        {member.nip ?? 'Tanpa NIP'}
                    </p>
                </div>
            ),
        },
        {
            key: 'email',
            label: 'Email',
            render: (member) => (
                <span className="break-all">{member.email}</span>
            ),
        },
        {
            key: 'roles',
            label: 'Peran',
            render: (member) => (
                <div className="flex flex-wrap gap-1.5">
                    {member.roles.length === 0 ? (
                        <span className="text-muted-foreground">—</span>
                    ) : (
                        member.roles.map((role) => (
                            <Badge key={role} variant="outline">
                                {roleLabels[role] ?? role}
                            </Badge>
                        ))
                    )}
                </div>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (member) => (
                <div className="flex flex-wrap gap-1.5">
                    {member.is_active ? (
                        <Badge variant="secondary">Aktif</Badge>
                    ) : (
                        <Badge variant="destructive">Nonaktif</Badge>
                    )}
                    {member.has_password && (
                        <Badge variant="outline">Sudah aktivasi</Badge>
                    )}
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <ListSearch
                    value={search}
                    onValueChange={setSearch}
                    placeholder="Cari nama, NIP, atau email"
                    className="max-w-sm"
                />
                <StaffDialog />
            </div>

            <DataList
                items={filtered}
                columns={columns}
                actions={(member) => (
                    <div className="flex flex-wrap justify-end gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => router.post(invite.url(member.id))}
                        >
                            <Mail /> Undang
                        </Button>
                        <StaffDialog staff={member} />
                        <StatusDialog staff={member} />
                    </div>
                )}
                empty="Belum ada akun guru atau staf."
            />
        </div>
    );
}
