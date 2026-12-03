import { Head } from '@inertiajs/react';
import { GraduationCap, Printer } from 'lucide-react';
import type { ReactNode } from 'react';
import Heading from '@/components/heading';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { copy } from '@/copy';
import { formatDate } from '@/lib/datetime';
import type { StudentDetail } from '@/types/dashboard';

const TYPE_LABELS: Record<string, string> = {
    pengantar: 'Surat Pengantar',
    keterangan: 'Surat Keterangan PKL',
};

/**
 * M8.3 / BR-83: one student detail screen. Kaprog and Hubin get the print
 * button; Walas, Guru, and the student read the same layout (the scope is
 * enforced server-side).
 */
export default function StudentShow({ detail }: { detail: StudentDetail }) {
    const { student, application, report, grade, documents, timeline } = detail;

    return (
        <>
            <Head title={student.name} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title={student.name}
                        description={`${student.nis} · ${student.classroom ?? '-'} · ${student.major ?? '-'}`}
                    />
                    {detail.canPrint && detail.printUrl && (
                        <Button asChild variant="outline">
                            <a href={detail.printUrl}>
                                <Printer className="size-4" aria-hidden />
                                Cetak formulir penilaian
                            </a>
                        </Button>
                    )}
                </div>

                {application && (
                    <Card className="gap-0 py-0">
                        <CardContent className="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
                            <Field
                                label="Perusahaan"
                                value={application.company}
                            />
                            <Field
                                label="Guru pembimbing"
                                value={
                                    application.supervisor ?? 'Belum ditetapkan'
                                }
                            />
                            <Field
                                label="Status"
                                value={
                                    <StatusBadge status={application.status} />
                                }
                            />
                            <Field
                                label="Periode PKL"
                                value={`${formatDate(application.start_date)} – ${formatDate(application.end_date)}`}
                            />
                        </CardContent>
                    </Card>
                )}

                {report && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Pengesahan laporan
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            <p className="text-body-sm text-muted-foreground">
                                Status {report.status} · langkah{' '}
                                {report.current_step ?? '-'}
                            </p>
                            <ol className="space-y-2">
                                {report.steps.map((step) => (
                                    <li
                                        key={step.step_no ?? step.status}
                                        className="flex flex-wrap items-center justify-between gap-2 rounded-md border p-2 text-body-sm"
                                    >
                                        <span>
                                            Langkah {step.step_no ?? '-'}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {step.signer ??
                                                'Belum ditandatangani'}
                                            {step.signed_at
                                                ? ` · ${formatDate(step.signed_at)}`
                                                : ''}
                                        </span>
                                        <StatusBadge status={step.status} />
                                    </li>
                                ))}
                            </ol>
                        </CardContent>
                    </Card>
                )}

                {grade && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Nilai akhir
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-1">
                            <p className="text-headline-lg font-semibold">
                                {grade.final_score}
                            </p>
                            {grade.is_pass !== null && (
                                <p className="text-body-sm text-muted-foreground">
                                    {grade.is_pass ? 'Lulus' : 'Tidak lulus'} ·
                                    dirilis {formatDate(grade.released_at)}
                                </p>
                            )}
                        </CardContent>
                    </Card>
                )}

                {documents.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Dokumen</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {documents.map((document) => (
                                <div
                                    key={document.id}
                                    className="flex flex-wrap items-center justify-between gap-2 text-body-sm"
                                >
                                    <span>
                                        {TYPE_LABELS[document.type] ??
                                            'Dokumen'}{' '}
                                        · {document.number}
                                    </span>
                                    <span className="flex items-center gap-2">
                                        <StatusBadge status={document.status} />
                                        <a
                                            className="text-primary underline"
                                            href={document.download_url}
                                        >
                                            Unduh
                                        </a>
                                    </span>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}

                {timeline.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <GraduationCap className="size-4" aria-hidden />
                                Linimasa
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {timeline.map((event, index) => (
                                <div
                                    key={`${event.action}-${index}`}
                                    className="space-y-0.5 text-body-sm"
                                >
                                    <p className="font-medium">
                                        {event.status_to ?? event.action}
                                    </p>
                                    {event.note && (
                                        <p className="text-muted-foreground">
                                            {event.note}
                                        </p>
                                    )}
                                    <p className="text-label-sm text-muted-foreground">
                                        {formatDate(event.created_at)}
                                    </p>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

StudentShow.layout = {
    breadcrumbs: [{ title: copy.nav.dashboard, href: '/beranda' }],
};

function Field({ label, value }: { label: string; value: ReactNode }) {
    return (
        <div className="space-y-0.5">
            <p className="text-label-sm text-muted-foreground">{label}</p>
            <div className="font-medium">{value}</div>
        </div>
    );
}
