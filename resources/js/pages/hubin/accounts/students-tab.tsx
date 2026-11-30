import { Form, router } from '@inertiajs/react';
import { Mail, Pencil, Plus, Power, PowerOff } from 'lucide-react';
import { useMemo, useState, type ComponentProps } from 'react';
import { BulkActionBar } from '@/components/bulk-action-bar';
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
import { cn } from '@/lib/utils';
import { invite as inviteMany } from '@/routes/accounts';
import { invite, status, store, update } from '@/routes/accounts/students';

export type Classroom = {
    id: number;
    name: string;
    grade_level: number | null;
    major: { id: number; code: string; name: string };
};

export type Enrollment = {
    academic_year_id: number;
    academic_year: string;
    classroom_id: number;
    classroom: string;
    major: string;
    attendance_no: number | null;
    status: string;
};

export type Student = {
    id: number;
    user_id: number;
    nis: string;
    nisn: string | null;
    phone: string | null;
    address: string | null;
    name: string;
    email: string;
    is_active: boolean;
    has_password: boolean;
    roles: string[];
    enrollments: Enrollment[];
};

type YearOption = { id: number; name: string } | null;

const selectClass =
    'h-touch w-full rounded-md border border-input bg-transparent px-3 py-2 text-body-md shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

function Select({ className, ...props }: ComponentProps<'select'>) {
    return <select className={cn(selectClass, className)} {...props} />;
}

function currentEnrollment(
    student: Student,
    year: YearOption,
): Enrollment | undefined {
    if (year === null) {
        return undefined;
    }

    return student.enrollments.find(
        (item) => item.academic_year_id === year.id,
    );
}

function StudentDialog({
    student,
    classrooms,
    currentYear,
}: {
    student?: Student;
    classrooms: Classroom[];
    currentYear: YearOption;
}) {
    const [open, setOpen] = useState(false);
    const action = student ? update.form(student.id) : store.form();
    const enrollment = student
        ? currentEnrollment(student, currentYear)
        : undefined;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                {student ? (
                    <Button variant="ghost" size="sm">
                        <Pencil /> Ubah
                    </Button>
                ) : (
                    <Button>
                        <Plus /> Tambah siswa
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        {student ? 'Ubah akun siswa' : 'Tambah akun siswa'}
                    </DialogTitle>
                    <DialogDescription>
                        Email wajib memakai domain sekolah. Kelas diisi untuk
                        tahun ajaran berjalan.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={student?.id ?? 'baru'}
                    {...action}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="s-name">Nama lengkap</Label>
                                    <Input
                                        id="s-name"
                                        name="name"
                                        maxLength={150}
                                        defaultValue={student?.name ?? ''}
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="s-email">
                                        Email sekolah
                                    </Label>
                                    <Input
                                        id="s-email"
                                        name="email"
                                        type="email"
                                        defaultValue={student?.email ?? ''}
                                        placeholder="nama.depan@smkn1kotabekasi.sch.id"
                                        required
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="s-nis">NIS</Label>
                                    <Input
                                        id="s-nis"
                                        name="nis"
                                        maxLength={30}
                                        defaultValue={student?.nis ?? ''}
                                        required
                                    />
                                    <InputError message={errors.nis} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="s-nisn">NISN</Label>
                                    <Input
                                        id="s-nisn"
                                        name="nisn"
                                        maxLength={20}
                                        defaultValue={student?.nisn ?? ''}
                                    />
                                    <InputError message={errors.nisn} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="s-class">Kelas</Label>
                                    <Select
                                        id="s-class"
                                        name="classroom_id"
                                        defaultValue={
                                            enrollment?.classroom_id ?? ''
                                        }
                                        required
                                    >
                                        <option value="" disabled>
                                            Pilih kelas
                                        </option>
                                        {classrooms.map((classroom) => (
                                            <option
                                                key={classroom.id}
                                                value={classroom.id}
                                            >
                                                {classroom.name} ·{' '}
                                                {classroom.major.code}
                                            </option>
                                        ))}
                                    </Select>
                                    <InputError message={errors.classroom_id} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="s-attendance">
                                        No. absen
                                    </Label>
                                    <Input
                                        id="s-attendance"
                                        name="attendance_no"
                                        type="number"
                                        min={1}
                                        max={999}
                                        defaultValue={
                                            enrollment?.attendance_no ?? ''
                                        }
                                    />
                                    <InputError
                                        message={errors.attendance_no}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="s-phone">No. HP</Label>
                                    <Input
                                        id="s-phone"
                                        name="phone"
                                        maxLength={30}
                                        defaultValue={student?.phone ?? ''}
                                    />
                                    <InputError message={errors.phone} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="s-address">Alamat</Label>
                                    <Input
                                        id="s-address"
                                        name="address"
                                        maxLength={500}
                                        defaultValue={student?.address ?? ''}
                                    />
                                    <InputError message={errors.address} />
                                </div>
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

function StatusDialog({ student }: { student: Student }) {
    const [open, setOpen] = useState(false);
    const next = !student.is_active;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" size="sm">
                    {student.is_active ? <PowerOff /> : <Power />}
                    {student.is_active ? 'Nonaktifkan' : 'Aktifkan'}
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
                            : 'Sesi yang sedang berjalan langsung berakhir dan siswa tidak bisa masuk sampai diaktifkan lagi.'}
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
                                status.url(student.id),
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

function InviteButton({ student }: { student: Student }) {
    return (
        <Button
            variant="outline"
            size="sm"
            onClick={() => router.post(invite.url(student.id))}
        >
            <Mail /> Undang
        </Button>
    );
}

export function StudentsTab({
    students,
    classrooms,
    currentYear,
}: {
    students: Student[];
    classrooms: Classroom[];
    currentYear: YearOption;
}) {
    const [search, setSearch] = useState('');
    const [selected, setSelected] = useState<number[]>([]);

    const filtered = useMemo(() => {
        const term = search.trim().toLowerCase();

        if (term === '') {
            return students;
        }

        return students.filter(
            (student) =>
                student.name.toLowerCase().includes(term) ||
                student.nis.toLowerCase().includes(term) ||
                student.email.toLowerCase().includes(term),
        );
    }, [students, search]);

    const toggle = (id: number) =>
        setSelected((current) =>
            current.includes(id)
                ? current.filter((item) => item !== id)
                : [...current, id],
        );

    const columns: DataColumn<Student>[] = [
        {
            key: 'name',
            label: 'Siswa',
            render: (student) => (
                <div className="space-y-0.5">
                    <p className="font-medium">{student.name}</p>
                    <p className="data-tabular text-body-sm text-muted-foreground">
                        {student.nis}
                    </p>
                </div>
            ),
        },
        {
            key: 'email',
            label: 'Email',
            render: (student) => (
                <span className="break-all">{student.email}</span>
            ),
        },
        {
            key: 'class',
            label: 'Kelas',
            render: (student) => {
                const enrollment = currentEnrollment(student, currentYear);

                return enrollment ? (
                    <span>{enrollment.classroom}</span>
                ) : (
                    <span className="text-muted-foreground">—</span>
                );
            },
        },
        {
            key: 'status',
            label: 'Status',
            render: (student) => (
                <div className="flex flex-wrap gap-1.5">
                    {student.is_active ? (
                        <Badge variant="secondary">Aktif</Badge>
                    ) : (
                        <Badge variant="destructive">Nonaktif</Badge>
                    )}
                    {student.has_password ? (
                        <Badge variant="outline">Sudah aktivasi</Badge>
                    ) : (
                        <Badge variant="outline">Menunggu aktivasi</Badge>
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
                    placeholder="Cari nama, NIS, atau email"
                    className="max-w-sm"
                />
                <StudentDialog
                    classrooms={classrooms}
                    currentYear={currentYear}
                />
            </div>

            <DataList
                items={filtered}
                columns={columns}
                actions={(student) => (
                    <div className="flex flex-wrap items-end justify-end gap-2">
                        <label className="flex min-h-touch items-center gap-2 text-body-sm text-muted-foreground">
                            <Checkbox
                                checked={selected.includes(student.id)}
                                onCheckedChange={() => toggle(student.id)}
                                aria-label={`Pilih ${student.name}`}
                            />
                        </label>
                        <InviteButton student={student} />
                        <StudentDialog
                            student={student}
                            classrooms={classrooms}
                            currentYear={currentYear}
                        />
                        <StatusDialog student={student} />
                    </div>
                )}
                empty="Belum ada akun siswa. Tambahkan satu atau impor dari berkas."
            />

            <BulkActionBar
                count={selected.length}
                onClear={() => setSelected([])}
                actions={[
                    {
                        label: 'Kirim undangan',
                        onClick: () =>
                            router.post(
                                inviteMany.url(),
                                { users: selected },
                                {
                                    preserveScroll: true,
                                    onSuccess: () => setSelected([]),
                                },
                            ),
                    },
                ]}
            />
        </div>
    );
}
