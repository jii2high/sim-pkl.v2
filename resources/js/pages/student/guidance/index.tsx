import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, FileUp, Lock } from 'lucide-react';
import Heading from '@/components/heading';
import { GuidanceCounter } from '@/components/guidance/guidance-counter';
import { GuidanceEntryItem } from '@/components/guidance/guidance-entry-item';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { copy } from '@/copy';
import { finalPart, store } from '@/routes/guidance';
import type { GuidanceEntry, GuidanceSummary } from '@/types/supervision';

type StudentApplication = {
    id: number;
    status: string;
    company: string;
    supervisor: string | null;
};

export default function StudentGuidanceIndex({
    application,
    entries,
    summary,
}: {
    application: StudentApplication | null;
    entries: GuidanceEntry[];
    summary: GuidanceSummary;
}) {
    const uploadForm = useForm<{ file: File | null; note: string }>({
        file: null,
        note: '',
    });
    const markForm = useForm({});

    if (application === null) {
        return (
            <>
                <Head title={copy.bimbingan.title} />
                <div className="space-y-6">
                    <Heading
                        title={copy.bimbingan.title}
                        description={copy.bimbingan.description}
                    />
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Bimbingan tersedia setelah pengajuan kamu diterima
                        perusahaan.
                    </p>
                </div>
            </>
        );
    }

    const canUpload = application.status === 'sedang_pkl';

    const submitUpload = (): void => {
        uploadForm.post(store.url(), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => uploadForm.reset(),
        });
    };

    return (
        <>
            <Head title={copy.bimbingan.title} />

            <div className="space-y-6">
                <Heading
                    title={copy.bimbingan.title}
                    description={`${application.company} · ${copy.bimbingan.description}`}
                />

                <Card className="gap-3 py-4">
                    <CardHeader className="px-4">
                        <CardTitle className="text-base">
                            Progres bimbingan
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4 px-4">
                        <GuidanceCounter
                            replied={summary.replied_count}
                            required={summary.required}
                        />

                        {summary.final_part_marked_at !== null ? (
                            <p className="flex items-start gap-2 text-body-sm text-success">
                                <CheckCircle2
                                    className="mt-0.5 size-4 shrink-0"
                                    aria-hidden
                                />
                                {copy.bagianAkhir.reminder}
                            </p>
                        ) : (
                            <>
                                <Button
                                    type="button"
                                    onClick={() =>
                                        markForm.post(finalPart.url(), {
                                            preserveScroll: true,
                                        })
                                    }
                                    disabled={
                                        !summary.can_mark_final ||
                                        markForm.processing
                                    }
                                >
                                    {markForm.processing ? (
                                        <Spinner />
                                    ) : (
                                        <Lock aria-hidden />
                                    )}
                                    {copy.bagianAkhir.mark}
                                </Button>
                                {!summary.can_mark_final && (
                                    <p className="text-body-sm text-muted-foreground">
                                        {copy.bagianAkhir.locked}
                                    </p>
                                )}
                                <InputError
                                    message={
                                        (
                                            markForm.errors as Record<
                                                string,
                                                string
                                            >
                                        ).final_part
                                    }
                                />
                            </>
                        )}

                        {application.status !== 'sedang_pkl' && (
                            <p className="rounded-md bg-muted/50 p-2 text-body-sm text-muted-foreground">
                                Pengajuan tidak berstatus sedang PKL. Riwayat
                                bimbingan di bawah tampil sebagai arsip dan
                                tidak dapat diunggah lagi.
                            </p>
                        )}

                        <div className="grid gap-2">
                            <label
                                className="flex items-center gap-2 text-label-lg"
                                htmlFor="guidance-file"
                            >
                                <FileUp className="size-4" aria-hidden />
                                {copy.bimbingan.upload}
                            </label>
                            <input
                                id="guidance-file"
                                type="file"
                                accept=".pdf,.doc,.docx"
                                disabled={!canUpload}
                                className="block w-full text-body-sm"
                                onChange={(event) =>
                                    uploadForm.setData(
                                        'file',
                                        event.target.files?.[0] ?? null,
                                    )
                                }
                            />
                            <Textarea
                                value={uploadForm.data.note}
                                onChange={(event) =>
                                    uploadForm.setData(
                                        'note',
                                        event.target.value,
                                    )
                                }
                                placeholder="Catatan untuk guru (opsional)"
                                maxLength={500}
                                disabled={!canUpload}
                            />
                            <InputError message={uploadForm.errors.file} />
                            <Button
                                type="button"
                                variant="outline"
                                onClick={submitUpload}
                                disabled={
                                    !canUpload ||
                                    uploadForm.processing ||
                                    uploadForm.data.file === null
                                }
                            >
                                {uploadForm.processing && <Spinner />}{' '}
                                {copy.bimbingan.upload}
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <div className="space-y-3">
                    <h2 className="text-headline-sm">Riwayat</h2>
                    {entries.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                            Belum ada bimbingan. Unggah berkas pertama.
                        </p>
                    ) : (
                        entries.map((entry) => (
                            <GuidanceEntryItem key={entry.id} entry={entry} />
                        ))
                    )}
                </div>
            </div>
        </>
    );
}

StudentGuidanceIndex.layout = {
    breadcrumbs: [{ title: copy.nav.bimbingan, href: '/bimbingan' }],
};
