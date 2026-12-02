import { Head, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { ApprovalStepper } from '@/components/report/approval-stepper';
import { PdfPreview } from '@/components/report/pdf-preview';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { revise, store } from '@/routes/report';
import type { ReportApplication, ReportDetail } from '@/types/report';

const STATUS_LABEL: Record<string, string> = {
    menunggu_bagian_akhir: 'Menunggu Bagian Akhir',
    menunggu_unggah: 'Menunggu unggah laporan',
    dalam_pengesahan: 'Dalam pengesahan',
    menunggu_revisi: 'Menunggu revisi',
    legit: 'Sah',
};

function UploadForm({
    url,
    submitLabel,
}: {
    url: string;
    submitLabel: string;
}) {
    const form = useForm<{ file: File | null }>({ file: null });

    const submit = (): void => {
        form.post(url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <div className="space-y-2">
            <input
                type="file"
                accept=".pdf"
                className="block w-full text-body-sm"
                onChange={(event) =>
                    form.setData('file', event.target.files?.[0] ?? null)
                }
            />
            <InputError message={form.errors.file} />
            <Button
                type="button"
                onClick={submit}
                disabled={form.processing || form.data.file === null}
            >
                {form.processing && <Spinner />} {submitLabel}
            </Button>
        </div>
    );
}

export default function StudentReportIndex({
    application,
    report,
}: {
    application: ReportApplication | null;
    report: ReportDetail | null;
}) {
    if (application === null) {
        return (
            <>
                <Head title={copy.nav.laporan} />
                <Heading title={copy.nav.laporan} />
                <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                    Belum ada pengajuan PKL aktif.
                </p>
            </>
        );
    }

    const status = report?.status ?? 'menunggu_bagian_akhir';
    const awaitingFinalUpload = status === 'menunggu_unggah';
    const awaitingRevision = status === 'menunggu_revisi';

    return (
        <>
            <Head title={copy.nav.laporan} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.laporan}
                    description={`Laporan akhir PKL di ${application.company}.`}
                />

                <p className="text-body-sm text-muted-foreground">
                    Status:{' '}
                    <span className="font-medium text-foreground">
                        {STATUS_LABEL[status] ?? status}
                    </span>
                </p>

                {awaitingFinalUpload && (
                    <Card className="gap-3 py-4">
                        <CardHeader className="px-4">
                            <CardTitle className="text-base">
                                Unggah laporan final
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="px-4">
                            <p className="mb-3 text-body-sm text-muted-foreground">
                                Berkas PDF maksimal 20 MB. Ekspor dokumen Word
                                ke PDF lebih dahulu.
                            </p>
                            <UploadForm
                                url={store.url()}
                                submitLabel="Unggah laporan"
                            />
                        </CardContent>
                    </Card>
                )}

                {status === 'menunggu_bagian_akhir' && (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Tandai Bagian Akhir di menu Bimbingan sebelum mengunggah
                        laporan final.
                    </p>
                )}

                {report !== null && !awaitingFinalUpload && (
                    <>
                        {report.latest_note !== null && (
                            <Card className="gap-2 py-4">
                                <CardHeader className="px-4">
                                    <CardTitle className="text-base text-destructive">
                                        Catatan penolakan
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="px-4 text-body-sm">
                                    {report.latest_note}
                                </CardContent>
                            </Card>
                        )}

                        <Card className="gap-3 py-4">
                            <CardHeader className="px-4">
                                <CardTitle className="text-base">
                                    Rantai tanda tangan
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="px-4">
                                <ApprovalStepper approvals={report.approvals} />
                            </CardContent>
                        </Card>

                        <Card className="gap-3 py-4">
                            <CardHeader className="px-4">
                                <CardTitle className="text-base">
                                    Pratinjau laporan
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="px-4">
                                <PdfPreview versions={report.versions} />
                            </CardContent>
                        </Card>

                        {report.approval_sheet_url !== null && (
                            <Button asChild variant="outline">
                                <a href={report.approval_sheet_url}>
                                    Unduh lembar pengesahan
                                </a>
                            </Button>
                        )}

                        {awaitingRevision && (
                            <Card className="gap-3 py-4">
                                <CardHeader className="px-4">
                                    <CardTitle className="text-base">
                                        Unggah revisi
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="px-4">
                                    <UploadForm
                                        url={revise.url()}
                                        submitLabel="Unggah revisi"
                                    />
                                </CardContent>
                            </Card>
                        )}
                    </>
                )}
            </div>
        </>
    );
}

StudentReportIndex.layout = {
    breadcrumbs: [{ title: copy.nav.laporan, href: '/laporan' }],
};
