import { Form } from '@inertiajs/react';
import { Pencil, Plus, UserPlus } from 'lucide-react';
import { useState, type ComponentProps } from 'react';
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
import {
    end as endAssignment,
    store as storeAssignment,
} from '@/routes/master-data/assignments';
import {
    store as storeClass,
    update as updateClass,
} from '@/routes/master-data/classes';
import {
    store as storeMajor,
    update as updateMajor,
} from '@/routes/master-data/majors';

export type Major = {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
};

export type Classroom = {
    id: number;
    name: string;
    grade_level: number | null;
    is_active: boolean;
    academic_year_id: number;
    major_id: number;
    major: { id: number; code: string; name: string };
    academic_year: { id: number; name: string };
};

export type AssignmentRole = 'walas' | 'kaprog' | 'guru';

export type Assignment = {
    id: number;
    assignment_role: AssignmentRole;
    starts_at: string | null;
    ended_at: string | null;
    user: { id: number; name: string; email: string };
    major: { id: number; code: string; name: string } | null;
    classroom: { id: number; name: string } | null;
    academic_year: { id: number; name: string };
};

export type YearOption = {
    id: number;
    name: string;
    is_current: boolean;
};

export type StaffOption = {
    id: number;
    name: string;
    email: string;
};

const roleLabels: Record<AssignmentRole, string> = {
    walas: 'Wali Kelas',
    kaprog: 'Kaprog',
    guru: 'Guru Pembimbing',
};

const selectClass =
    'h-touch w-full rounded-md border border-input bg-transparent px-3 py-2 text-body-md shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

function Select({ className, ...props }: ComponentProps<'select'>) {
    return <select className={cn(selectClass, className)} {...props} />;
}

function ActiveField({ defaultChecked }: { defaultChecked: boolean }) {
    return (
        <label className="flex min-h-touch items-center gap-3 text-body-sm">
            <input type="hidden" name="is_active" value="0" />
            <Checkbox
                name="is_active"
                value="1"
                defaultChecked={defaultChecked}
            />
            Aktif
        </label>
    );
}

function MajorDialog({ major }: { major?: Major }) {
    const [open, setOpen] = useState(false);
    const action = major ? updateMajor.form(major.id) : storeMajor.form();

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                {major ? (
                    <Button variant="ghost" size="sm">
                        <Pencil /> Ubah
                    </Button>
                ) : (
                    <Button>
                        <Plus /> Tambah jurusan
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {major ? 'Ubah jurusan' : 'Tambah jurusan'}
                    </DialogTitle>
                    <DialogDescription>
                        Nama resmi dipakai pada surat; kode membantu pencarian.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={major?.id ?? 'baru'}
                    {...action}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="major-code">Kode</Label>
                                <Input
                                    id="major-code"
                                    name="code"
                                    maxLength={20}
                                    defaultValue={major?.code ?? ''}
                                    required
                                />
                                <InputError message={errors.code} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="major-name">Nama resmi</Label>
                                <Input
                                    id="major-name"
                                    name="name"
                                    maxLength={120}
                                    defaultValue={major?.name ?? ''}
                                    required
                                />
                                <InputError message={errors.name} />
                            </div>

                            <ActiveField
                                defaultChecked={major?.is_active ?? true}
                            />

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

function ClassDialog({
    classroom,
    years,
    majors,
}: {
    classroom?: Classroom;
    years: YearOption[];
    majors: Major[];
}) {
    const [open, setOpen] = useState(false);
    const action = classroom
        ? updateClass.form(classroom.id)
        : storeClass.form();

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                {classroom ? (
                    <Button variant="ghost" size="sm">
                        <Pencil /> Ubah
                    </Button>
                ) : (
                    <Button
                        disabled={years.length === 0 || majors.length === 0}
                    >
                        <Plus /> Tambah kelas
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {classroom ? 'Ubah kelas' : 'Tambah kelas'}
                    </DialogTitle>
                    <DialogDescription>
                        Satu kelas milik satu tahun ajaran dan satu jurusan.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={classroom?.id ?? 'baru'}
                    {...action}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="class-year">Tahun ajaran</Label>
                                <Select
                                    id="class-year"
                                    name="academic_year_id"
                                    defaultValue={
                                        classroom?.academic_year_id ?? ''
                                    }
                                    required
                                >
                                    <option value="" disabled>
                                        Pilih tahun ajaran
                                    </option>
                                    {years.map((year) => (
                                        <option key={year.id} value={year.id}>
                                            {year.name}
                                        </option>
                                    ))}
                                </Select>
                                <InputError message={errors.academic_year_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="class-major">Jurusan</Label>
                                <Select
                                    id="class-major"
                                    name="major_id"
                                    defaultValue={classroom?.major_id ?? ''}
                                    required
                                >
                                    <option value="" disabled>
                                        Pilih jurusan
                                    </option>
                                    {majors.map((major) => (
                                        <option key={major.id} value={major.id}>
                                            {major.name}
                                        </option>
                                    ))}
                                </Select>
                                <InputError message={errors.major_id} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="class-name">
                                        Nama kelas
                                    </Label>
                                    <Input
                                        id="class-name"
                                        name="name"
                                        maxLength={80}
                                        defaultValue={classroom?.name ?? ''}
                                        placeholder="XII TJKT 1"
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="class-grade">Tingkat</Label>
                                    <Input
                                        id="class-grade"
                                        name="grade_level"
                                        type="number"
                                        min={1}
                                        max={12}
                                        defaultValue={
                                            classroom?.grade_level ?? 12
                                        }
                                    />
                                    <InputError message={errors.grade_level} />
                                </div>
                            </div>

                            <ActiveField
                                defaultChecked={classroom?.is_active ?? true}
                            />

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

function AssignmentDialog({
    years,
    majors,
    classrooms,
    staff,
}: {
    years: YearOption[];
    majors: Major[];
    classrooms: Classroom[];
    staff: StaffOption[];
}) {
    const [open, setOpen] = useState(false);
    const [role, setRole] = useState<AssignmentRole>('walas');
    const disabled =
        years.length === 0 || majors.length === 0 || staff.length === 0;

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (next) {
                    setRole('walas');
                }
            }}
        >
            <DialogTrigger asChild>
                <Button disabled={disabled}>
                    <UserPlus /> Tambah penugasan
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Tambah penugasan</DialogTitle>
                    <DialogDescription>
                        Wali Kelas terikat ke kelas; Kaprog dan guru terikat ke
                        jurusan. Peran aktif mengikuti penugasan ini.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...storeAssignment.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="assignment-year">
                                    Tahun ajaran
                                </Label>
                                <Select
                                    id="assignment-year"
                                    name="academic_year_id"
                                    required
                                >
                                    {years.map((year) => (
                                        <option key={year.id} value={year.id}>
                                            {year.name}
                                        </option>
                                    ))}
                                </Select>
                                <InputError message={errors.academic_year_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="assignment-user">
                                    Guru / staf
                                </Label>
                                <Select
                                    id="assignment-user"
                                    name="user_id"
                                    required
                                >
                                    <option value="" disabled>
                                        Pilih guru atau staf
                                    </option>
                                    {staff.map((person) => (
                                        <option
                                            key={person.id}
                                            value={person.id}
                                        >
                                            {person.name} — {person.email}
                                        </option>
                                    ))}
                                </Select>
                                <InputError message={errors.user_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="assignment-role">Jabatan</Label>
                                <Select
                                    id="assignment-role"
                                    name="assignment_role"
                                    value={role}
                                    onChange={(event) =>
                                        setRole(
                                            event.target
                                                .value as AssignmentRole,
                                        )
                                    }
                                    required
                                >
                                    <option value="walas">Wali Kelas</option>
                                    <option value="kaprog">Kaprog</option>
                                    <option value="guru">
                                        Guru Pembimbing
                                    </option>
                                </Select>
                                <InputError message={errors.assignment_role} />
                            </div>

                            {role === 'walas' ? (
                                <div className="grid gap-2">
                                    <Label htmlFor="assignment-class">
                                        Kelas
                                    </Label>
                                    <Select
                                        id="assignment-class"
                                        name="classroom_id"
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
                                                {classroom.name} —{' '}
                                                {classroom.academic_year.name}
                                            </option>
                                        ))}
                                    </Select>
                                    <InputError message={errors.classroom_id} />
                                </div>
                            ) : (
                                <div className="grid gap-2">
                                    <Label htmlFor="assignment-major">
                                        Jurusan
                                    </Label>
                                    <Select
                                        id="assignment-major"
                                        name="major_id"
                                        required
                                    >
                                        <option value="" disabled>
                                            Pilih jurusan
                                        </option>
                                        {majors.map((major) => (
                                            <option
                                                key={major.id}
                                                value={major.id}
                                            >
                                                {major.name}
                                            </option>
                                        ))}
                                    </Select>
                                    <InputError message={errors.major_id} />
                                </div>
                            )}

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />} Simpan penugasan
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export function AcademicTab({
    majors,
    classrooms,
    years,
    assignments,
    staff,
}: {
    majors: Major[];
    classrooms: Classroom[];
    years: YearOption[];
    assignments: Assignment[];
    staff: StaffOption[];
}) {
    const [search, setSearch] = useState('');
    const query = search.trim().toLowerCase();

    const match = (...parts: (string | null | undefined)[]): boolean =>
        parts.some((part) => (part ?? '').toLowerCase().includes(query));

    const visibleMajors = majors.filter((major) =>
        match(major.code, major.name),
    );
    const visibleClasses = classrooms.filter((classroom) =>
        match(
            classroom.name,
            classroom.major.name,
            classroom.academic_year.name,
        ),
    );
    const visibleAssignments = assignments.filter((assignment) =>
        match(
            assignment.user.name,
            assignment.user.email,
            roleLabels[assignment.assignment_role],
            assignment.classroom?.name,
            assignment.major?.name,
            assignment.academic_year.name,
        ),
    );

    const majorColumns: DataColumn<Major>[] = [
        {
            key: 'name',
            label: 'Nama resmi',
            render: (major) => (
                <span className="font-medium">{major.name}</span>
            ),
        },
        {
            key: 'code',
            label: 'Kode',
            render: (major) => (
                <span className="data-tabular text-muted-foreground">
                    {major.code}
                </span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (major) => (
                <Badge variant={major.is_active ? 'secondary' : 'outline'}>
                    {major.is_active ? 'Aktif' : 'Nonaktif'}
                </Badge>
            ),
        },
    ];

    const classColumns: DataColumn<Classroom>[] = [
        {
            key: 'name',
            label: 'Kelas',
            render: (classroom) => (
                <span className="font-medium">{classroom.name}</span>
            ),
        },
        {
            key: 'major',
            label: 'Jurusan',
            render: (classroom) => classroom.major.name,
        },
        {
            key: 'year',
            label: 'Tahun ajaran',
            render: (classroom) => classroom.academic_year.name,
        },
        {
            key: 'grade',
            label: 'Tingkat',
            render: (classroom) => classroom.grade_level ?? '—',
        },
        {
            key: 'status',
            label: 'Status',
            render: (classroom) => (
                <Badge variant={classroom.is_active ? 'secondary' : 'outline'}>
                    {classroom.is_active ? 'Aktif' : 'Nonaktif'}
                </Badge>
            ),
        },
    ];

    const assignmentColumns: DataColumn<Assignment>[] = [
        {
            key: 'name',
            label: 'Guru / staf',
            render: (assignment) => (
                <span className="font-medium">{assignment.user.name}</span>
            ),
        },
        {
            key: 'role',
            label: 'Jabatan',
            render: (assignment) => roleLabels[assignment.assignment_role],
        },
        {
            key: 'scope',
            label: 'Cakupan',
            render: (assignment) =>
                assignment.classroom?.name ?? assignment.major?.name ?? '—',
        },
        {
            key: 'year',
            label: 'Tahun ajaran',
            render: (assignment) => assignment.academic_year.name,
        },
        {
            key: 'status',
            label: 'Status',
            render: (assignment) =>
                assignment.ended_at === null ? (
                    <Badge variant="secondary">Aktif</Badge>
                ) : (
                    <Badge variant="outline">Berakhir</Badge>
                ),
        },
    ];

    return (
        <div className="space-y-8">
            <ListSearch
                value={search}
                onValueChange={setSearch}
                placeholder="Cari jurusan, kelas, atau guru"
            />

            <section className="space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 className="text-headline-sm">Jurusan</h2>
                        <p className="text-body-sm text-muted-foreground">
                            Delapan kompetensi keahlian sekolah; nama resmi
                            dipakai pada surat.
                        </p>
                    </div>
                    <MajorDialog />
                </div>

                <DataList
                    items={visibleMajors}
                    columns={majorColumns}
                    actions={(major) => <MajorDialog major={major} />}
                    empty="Belum ada jurusan yang cocok."
                />
            </section>

            <section className="space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 className="text-headline-sm">Kelas</h2>
                        <p className="text-body-sm text-muted-foreground">
                            Kelas diikat ke tahun ajaran dan jurusan.
                        </p>
                    </div>
                    <ClassDialog years={years} majors={majors} />
                </div>

                <DataList
                    items={visibleClasses}
                    columns={classColumns}
                    actions={(classroom) => (
                        <ClassDialog
                            classroom={classroom}
                            years={years}
                            majors={majors}
                        />
                    )}
                    empty="Belum ada kelas yang cocok."
                />
            </section>

            <section className="space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 className="text-headline-sm">Penugasan</h2>
                        <p className="text-body-sm text-muted-foreground">
                            Wali Kelas, Kaprog, dan guru pembimbing. Menugaskan
                            orang baru menutup penugasan lama pada cakupan yang
                            sama.
                        </p>
                    </div>
                    <AssignmentDialog
                        years={years}
                        majors={majors}
                        classrooms={classrooms}
                        staff={staff}
                    />
                </div>

                <DataList
                    items={visibleAssignments}
                    columns={assignmentColumns}
                    actions={(assignment) =>
                        assignment.ended_at === null && (
                            <Form
                                {...endAssignment.form(assignment.id)}
                                options={{ preserveScroll: true }}
                            >
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        size="sm"
                                        disabled={processing}
                                    >
                                        {processing && <Spinner />} Akhiri
                                    </Button>
                                )}
                            </Form>
                        )
                    }
                    empty="Belum ada penugasan yang cocok."
                />
            </section>
        </div>
    );
}
