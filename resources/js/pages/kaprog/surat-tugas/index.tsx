import { Head, Link, useForm } from '@inertiajs/react';
import {
    CalendarClock,
    Download,
    FileCheck2,
    FilePlus2,
    Users,
} from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import { store as storeVisitation } from '@/routes/visitation';
import type {
    SupervisorLetter,
    VisitationCompany,
    VisitationLetter,
    VisitationTeacherOption,
} from '@/types/supervision';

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

function LetterList({ letters }: { letters: SupervisorLetter[] }) {
    if (letters.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                Belum ada surat tugas pembimbing.
            </p>
        );
    }

    return (
        <div className="space-y-3">
            {letters.map((letter) => (
                <Card key={letter.id} className="gap-2 py-3">
                    <CardContent className="space-y-2 px-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <p className="flex items-center gap-2 font-medium">
                                <FileCheck2
                                    className="size-4 text-muted-foreground"
                                    aria-hidden
                                />
                                {letter.number}
                            </p>
                            <StatusBadge status={letter.status} />
                        </div>
                        <p className="text-body-sm text-muted-foreground">
                            {letter.company?.name ?? '-'} ·{' '}
                            {letter.supervisor?.name ?? '-'}
                        </p>
                        <p className="flex items-center gap-2 text-body-sm">
                            <Users
                                className="size-3.5 text-muted-foreground"
                                aria-hidden
                            />
                            {letter.members.length} siswa
                        </p>
                        <Button asChild size="sm" variant="outline">
                            <a href={letter.download_url}>
                                <Download className="size-4" aria-hidden />
                                Unduh PDF
                            </a>
                        </Button>
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}

export default function KaprogSuratTugasIndex({
    tab = 'pembimbing',
    letters,
    visitations,
    visitation_companies,
    visitation_teachers,
    visit_validity_days,
}: {
    tab?: string;
    letters: SupervisorLetter[];
    visitations: VisitationLetter[];
    visitation_companies: VisitationCompany[];
    visitation_teachers: VisitationTeacherOption[];
    visit_validity_days: number;
}) {
    return (
        <>
            <Head title={copy.nav.suratTugas} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.suratTugas}
                    description="Surat tugas pembimbing dan visitasi."
                />

                <Tabs value={tab}>
                    <TabsList variant="line" className="w-full justify-start">
                        <TabsTrigger value="pembimbing" asChild>
                            <Link
                                href="/surat-tugas?tab=pembimbing"
                                preserveScroll
                            >
                                Pembimbing
                            </Link>
                        </TabsTrigger>
                        <TabsTrigger value="visitasi" asChild>
                            <Link
                                href="/surat-tugas?tab=visitasi"
                                preserveScroll
                            >
                                {copy.visitasi.title}
                            </Link>
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="pembimbing" className="pt-4">
                        <LetterList letters={letters} />
                    </TabsContent>

                    <TabsContent value="visitasi" className="space-y-4 pt-4">
                        <VisitationIssueForm
                            companies={visitation_companies}
                            teachers={visitation_teachers}
                            validityDays={visit_validity_days}
                        />
                        <div className="space-y-3">
                            {visitations.map((letter) => (
                                <Card key={letter.id} className="gap-2 py-3">
                                    <CardContent className="space-y-2 px-4">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <p className="font-medium">
                                                {letter.number}
                                            </p>
                                            <StatusBadge
                                                status={letter.status}
                                            />
                                        </div>
                                        <p className="text-body-sm text-muted-foreground">
                                            {letter.company?.name ?? '-'} ·{' '}
                                            {letter.supervisor?.name ?? '-'}
                                        </p>
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <a href={letter.download_url}>
                                                <Download
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Unduh PDF
                                            </a>
                                        </Button>
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}

KaprogSuratTugasIndex.layout = {
    breadcrumbs: [{ title: copy.nav.suratTugas, href: '/surat-tugas' }],
};
