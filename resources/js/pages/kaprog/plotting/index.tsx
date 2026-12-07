import { Head, router } from '@inertiajs/react';
import { Users } from 'lucide-react';
import { useState } from 'react';
import { DataList, type DataColumn } from '@/components/data-list';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import { SearchSelect } from '@/components/search-select';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { assign } from '@/routes/plotting';
import type {
    PlottingCompany,
    TeacherLoad,
    TeacherOption,
} from '@/types/supervision';

function PlotAction({
    company,
    teachers,
}: {
    company: PlottingCompany;
    teachers: TeacherOption[];
}) {
    const [teacherId, setTeacherId] = useState(
        company.suggested_teacher?.id ?? 0,
    );
    const [processing, setProcessing] = useState(false);

    if (company.unassigned.length === 0) {
        return <span className="text-body-sm text-muted-foreground">—</span>;
    }

    const submit = (): void => {
        setProcessing(true);
        router.post(
            assign.url(),
            {
                company_period_id: company.company_period_id,
                teacher_user_id: teacherId,
                application_ids: company.unassigned.map((row) => row.id),
            },
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
            <SearchSelect
                value={teacherId}
                onChange={setTeacherId}
                options={teachers.map((teacher) => ({
                    value: teacher.id,
                    label: teacher.name,
                }))}
                placeholder="Pilih guru"
                searchPlaceholder="Cari guru"
                emptyText="Guru tidak ditemukan."
                className="sm:w-56"
            />
            <Button
                type="button"
                size="sm"
                onClick={submit}
                disabled={teacherId === 0 || processing}
            >
                {processing && <Spinner />} Plot {company.unassigned.length}{' '}
                siswa
            </Button>
        </div>
    );
}

function TeacherLoads({ loads }: { loads: TeacherLoad[] }) {
    return (
        <Card className="gap-0 py-0">
            <ul className="divide-y">
                {loads.map((load) => (
                    <li
                        key={load.teacher.id}
                        className="flex items-start justify-between gap-3 p-3"
                    >
                        <div className="min-w-0 space-y-0.5">
                            <p className="flex items-center gap-2 text-body-sm font-medium">
                                <Users
                                    className="size-4 text-muted-foreground"
                                    aria-hidden
                                />
                                {load.teacher.name}
                            </p>
                            <p className="text-label-sm text-muted-foreground">
                                {load.companies
                                    .map(
                                        (company) =>
                                            `${company.name} (${company.count})`,
                                    )
                                    .join(' · ')}
                            </p>
                        </div>
                        <span className="data-tabular shrink-0 text-label-md">
                            {load.student_count} siswa
                        </span>
                    </li>
                ))}
            </ul>
        </Card>
    );
}

export default function PlottingIndex({
    companies,
    teacher_loads,
    teachers,
}: {
    companies: PlottingCompany[];
    teacher_loads: TeacherLoad[];
    teachers: TeacherOption[];
}) {
    const columns: DataColumn<PlottingCompany>[] = [
        {
            key: 'company',
            label: 'Nama perusahaan',
            render: (row) => (
                <div className="space-y-0.5">
                    <p className="font-medium">{row.company.name}</p>
                    <p className="text-label-sm text-muted-foreground">
                        {row.company.address ?? 'Alamat belum diisi'}
                    </p>
                </div>
            ),
        },
        {
            key: 'students',
            label: 'Jumlah siswa',
            render: (row) => (
                <div className="space-y-0.5">
                    <p className="data-tabular">{row.student_count} siswa</p>
                    <p className="text-label-sm text-muted-foreground">
                        {row.assigned_count} sudah diplot
                    </p>
                </div>
            ),
        },
        {
            key: 'teachers',
            label: 'Guru pembimbing',
            render: (row) =>
                row.teachers.length === 0 ? (
                    <span className="text-muted-foreground">Belum diplot</span>
                ) : (
                    <ul className="space-y-0.5">
                        {row.teachers.map((teacher) => (
                            <li key={teacher.id}>
                                {teacher.name}{' '}
                                <span className="text-muted-foreground">
                                    ({teacher.count})
                                </span>
                            </li>
                        ))}
                    </ul>
                ),
        },
    ];

    return (
        <>
            <Head title={copy.plotting.title} />

            <div className="space-y-8">
                <Heading
                    title={copy.plotting.title}
                    description={copy.plotting.description}
                />

                <section className="space-y-3">
                    <div className="space-y-1">
                        <h2 className="text-headline-sm">
                            Perusahaan &amp; guru pembimbing
                        </h2>
                        <p className="text-body-sm text-muted-foreground">
                            {copy.plotting.capHint}
                        </p>
                    </div>

                    <DataList
                        items={companies}
                        columns={columns}
                        actions={(row) => (
                            <PlotAction company={row} teachers={teachers} />
                        )}
                        empty="Belum ada siswa sedang PKL pada jurusanmu."
                    />
                </section>

                <section className="space-y-3">
                    <div className="space-y-1">
                        <h2 className="text-headline-sm">
                            Beban guru pembimbing
                        </h2>
                        <p className="text-body-sm text-muted-foreground">
                            Jumlah siswa yang dibimbing tiap guru pada
                            jurusanmu.
                        </p>
                    </div>

                    {teacher_loads.length === 0 ? (
                        <EmptyState>
                            Belum ada penugasan pembimbing untuk ditampilkan.
                        </EmptyState>
                    ) : (
                        <TeacherLoads loads={teacher_loads} />
                    )}
                </section>
            </div>
        </>
    );
}

PlottingIndex.layout = {
    breadcrumbs: [{ title: copy.nav.plotting, href: '/plotting' }],
};
