import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, FileText, MessageSquare } from 'lucide-react';
import Heading from '@/components/heading';
import { GuidanceCounter } from '@/components/guidance/guidance-counter';
import { GuidanceEntryItem } from '@/components/guidance/guidance-entry-item';
import InputError from '@/components/input-error';
import { ReportSignActions } from '@/components/report/report-sign-actions';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { copy } from '@/copy';
import { feedback, index } from '@/routes/guidance';
import {
    approve as approveReport,
    reject as rejectReport,
} from '@/routes/report/step1';
import type { GuidanceEntry, GuidanceSummary } from '@/types/supervision';

type TeacherApplication = {
    id: number;
    status: string;
    company: string;
    student: { name: string; nis: string };
    classroom: string;
    supervisor: string | null;
};

function FeedbackForm({ entry }: { entry: GuidanceEntry }) {
    const form = useForm<{ feedback: string; file: File | null }>({
        feedback: '',
        file: null,
    });

    const submit = (): void => {
        form.post(feedback.url(entry.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <div className="space-y-2 border-t pt-2">
            <label
                className="flex items-center gap-2 text-label-lg"
                htmlFor={`feedback-${entry.id}`}
            >
                <MessageSquare className="size-4" aria-hidden />
                {copy.bimbingan.feedback}
            </label>
            <Textarea
                id={`feedback-${entry.id}`}
                value={form.data.feedback}
                onChange={(event) =>
                    form.setData('feedback', event.target.value)
                }
                maxLength={1000}
                placeholder="Tulis arahan atau catatan perbaikan."
            />
            <input
                type="file"
                accept=".pdf,.doc,.docx"
                className="block w-full text-body-sm"
                onChange={(event) =>
                    form.setData('file', event.target.files?.[0] ?? null)
                }
            />
            <InputError message={form.errors.feedback} />
            <InputError message={form.errors.file} />
            <Button
                type="button"
                size="sm"
                onClick={submit}
                disabled={
                    form.processing ||
                    (form.data.feedback.trim() === '' &&
                        form.data.file === null)
                }
            >
                {form.processing && <Spinner />} Kirim umpan balik
            </Button>
        </div>
    );
}

export default function GuruGuidanceShow({
    application,
    entries,
    summary,
    report,
}: {
    application: TeacherApplication;
    entries: GuidanceEntry[];
    summary: GuidanceSummary;
    report: {
        id: number;
        status: string;
        current_step: number | null;
        version_no: number;
        can_sign_step1: boolean;
    } | null;
}) {
    return (
        <>
            <Head title={`Bimbingan ${application.student.name}`} />

            <div className="space-y-6">
                <div>
                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="mb-2 -ml-2"
                    >
                        <Link href={index.url()}>
                            <ArrowLeft aria-hidden /> Kembali
                        </Link>
                    </Button>
                    <Heading
                        title={application.student.name}
                        description={`${application.student.nis} · ${application.classroom} · ${application.company}`}
                    />
                </div>

                <Card className="gap-3 py-4">
                    <CardHeader className="px-4">
                        <CardTitle className="text-base">
                            Progres bimbingan
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="px-4">
                        <GuidanceCounter
                            replied={summary.replied_count}
                            required={summary.required}
                        />
                    </CardContent>
                </Card>

                <div className="space-y-3">
                    {entries.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                            Siswa belum mengunggah bimbingan.
                        </p>
                    ) : (
                        entries.map((entry) => (
                            <div key={entry.id} className="space-y-2">
                                {entry.student_file?.extension === 'pdf' && (
                                    <iframe
                                        title={`Pratinjau ${entry.student_file.name}`}
                                        src={entry.student_file.url}
                                        className="h-96 w-full rounded-md border"
                                    />
                                )}
                                <GuidanceEntryItem
                                    entry={entry}
                                    footer={
                                        entry.replied_at === null &&
                                        entry.archived_at === null ? (
                                            <FeedbackForm entry={entry} />
                                        ) : undefined
                                    }
                                />
                            </div>
                        ))
                    )}
                </div>

                {entries.some(
                    (entry) =>
                        entry.student_file !== null &&
                        entry.student_file.extension !== 'pdf',
                ) && (
                    <p className="flex items-center gap-2 text-body-sm text-muted-foreground">
                        <FileText className="size-4" aria-hidden />
                        Berkas Word diunduh sebagai berkas asli.
                    </p>
                )}

                <div data-slot="aksi-lanjutan">
                    {report !== null && report.can_sign_step1 && (
                        <Card className="gap-3 py-4">
                            <CardHeader className="px-4">
                                <CardTitle className="text-base">
                                    ACC Laporan Final
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2 px-4">
                                <p className="text-body-sm text-muted-foreground">
                                    Laporan final versi {report.version_no}{' '}
                                    menunggu persetujuanmu sebagai Guru
                                    Pembimbing.
                                </p>
                                <ReportSignActions
                                    approveUrl={approveReport.url(report.id)}
                                    rejectUrl={rejectReport.url(report.id)}
                                />
                            </CardContent>
                        </Card>
                    )}
                </div>
            </div>
        </>
    );
}

GuruGuidanceShow.layout = {
    breadcrumbs: [{ title: copy.nav.bimbingan, href: '/bimbingan' }],
};
