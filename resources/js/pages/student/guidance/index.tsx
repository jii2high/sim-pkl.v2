import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, ChevronDown, FileUp } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { GuidanceEntryItem } from '@/components/guidance/guidance-entry-item';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { copy } from '@/copy';
import { cn } from '@/lib/utils';
import { finalPart, store } from '@/routes/guidance';
import type { GuidanceEntry, GuidanceSummary } from '@/types/supervision';

type StudentApplication = {
    id: number;
    status: string;
    company: string;
    supervisor: string | null;
};

function formatDateTime(value: string | null): string {
    if (value === null) {
        return '-';
    }

    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function FinalPartField({
    summary,
    processing,
    onConfirm,
}: {
    summary: GuidanceSummary;
    processing: boolean;
    onConfirm: () => void;
}) {
    const [confirmOpen, setConfirmOpen] = useState(false);
    const marked = summary.final_part_marked_at !== null;
    const canMark = summary.can_mark_final && !marked;
    const locked = !marked && !summary.can_mark_final;

    return (
        <div className="space-y-1">
            <div className="flex items-start gap-2">
                <Checkbox
                    id="final-part"
                    checked={marked}
                    disabled={!canMark || processing}
                    onCheckedChange={(value) => {
                        if (value === true && canMark) {
                            setConfirmOpen(true);
                        }
                    }}
                    className="mt-0.5"
                />
                <label
                    htmlFor="final-part"
                    title={locked ? copy.bagianAkhir.locked : undefined}
                    onClick={(event) => {
                        if (locked) {
                            event.preventDefault();
                            toast.error(copy.bagianAkhir.locked);
                        }
                    }}
                    className={cn(
                        'text-body-sm',
                        !canMark && 'text-muted-foreground',
                    )}
                >
                    Bagian akhir laporan
                    {locked && (
                        <span className="mt-0.5 block text-label-sm">
                            {copy.bagianAkhir.locked}
                        </span>
                    )}
                    {marked && (
                        <span className="mt-0.5 flex items-start gap-2 text-label-sm text-success">
                            <CheckCircle2
                                className="mt-0.5 size-3.5 shrink-0"
                                aria-hidden
                            />
                            {copy.bagianAkhir.reminder}
                        </span>
                    )}
                </label>
            </div>

            <Dialog open={confirmOpen} onOpenChange={setConfirmOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tandai Bagian Akhir?</DialogTitle>
                        <DialogDescription>
                            Setelah ditandai, bimbingan dianggap selesai dan
                            kamu dapat mengunggah laporan final. Tindakan ini
                            tidak dapat dibatalkan.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setConfirmOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            disabled={processing}
                            onClick={() => {
                                setConfirmOpen(false);
                                onConfirm();
                            }}
                        >
                            {processing && <Spinner />} Tandai Bagian Akhir
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

function GuidanceHistory({ entries }: { entries: GuidanceEntry[] }) {
    const [openId, setOpenId] = useState<number | null>(null);

    return (
        <div className="divide-y rounded-lg border bg-card">
            {entries.map((entry) => {
                const open = openId === entry.id;
                const replied = entry.replied_at !== null;

                return (
                    <div key={entry.id}>
                        <button
                            type="button"
                            aria-expanded={open}
                            onClick={() => setOpenId(open ? null : entry.id)}
                            className="flex w-full items-center gap-3 p-3 text-left hover:bg-muted/40"
                        >
                            <ChevronDown
                                className={cn(
                                    'size-4 shrink-0 text-muted-foreground transition-transform',
                                    open && 'rotate-180',
                                )}
                                aria-hidden
                            />
                            <span className="min-w-0 flex-1">
                                <span className="block truncate text-body-sm font-medium">
                                    {entry.student_file?.name ??
                                        'Berkas bimbingan'}
                                </span>
                                <span className="block text-label-sm text-muted-foreground">
                                    Diunggah {formatDateTime(entry.uploaded_at)}
                                </span>
                            </span>
                            <span
                                className={cn(
                                    'shrink-0 text-label-sm',
                                    replied
                                        ? 'text-success'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {replied ? 'Sudah dibalas' : 'Menunggu guru'}
                            </span>
                        </button>

                        {open && (
                            <div className="border-t p-3">
                                <GuidanceEntryItem entry={entry} />
                            </div>
                        )}
                    </div>
                );
            })}
        </div>
    );
}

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
                    <EmptyState>
                        Bimbingan tersedia setelah pengajuan kamu diterima
                        perusahaan.
                    </EmptyState>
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
                            Unggah draft laporan
                        </CardTitle>
                        <p className="text-body-sm text-muted-foreground">
                            Guru pembimbing:{' '}
                            <span className="font-medium text-foreground">
                                {application.supervisor ?? 'Belum ditetapkan'}
                            </span>
                        </p>
                    </CardHeader>

                    <CardContent className="space-y-4 px-4">
                        <div className="grid gap-2">
                            <label
                                className="flex items-center gap-2 text-label-lg"
                                htmlFor="guidance-file"
                            >
                                <FileUp className="size-4" aria-hidden />
                                Berkas bimbingan
                            </label>
                            <Input
                                id="guidance-file"
                                type="file"
                                accept=".pdf,.doc,.docx"
                                disabled={!canUpload}
                                onChange={(event) =>
                                    uploadForm.setData(
                                        'file',
                                        event.target.files?.[0] ?? null,
                                    )
                                }
                            />
                            <p className="text-label-sm text-muted-foreground">
                                PDF, DOC, atau DOCX, maksimal 10 MB.
                            </p>
                            <InputError message={uploadForm.errors.file} />
                        </div>

                        <div className="grid gap-2">
                            <label
                                className="text-label-lg"
                                htmlFor="guidance-note"
                            >
                                Catatan untuk guru
                            </label>
                            <Textarea
                                id="guidance-note"
                                value={uploadForm.data.note}
                                onChange={(event) =>
                                    uploadForm.setData(
                                        'note',
                                        event.target.value,
                                    )
                                }
                                placeholder="Tulis bagian yang ingin dibahas (opsional)"
                                maxLength={500}
                                disabled={!canUpload}
                            />
                        </div>

                        <FinalPartField
                            summary={summary}
                            processing={markForm.processing}
                            onConfirm={() =>
                                markForm.post(finalPart.url(), {
                                    preserveScroll: true,
                                })
                            }
                        />
                        <InputError
                            message={
                                (markForm.errors as Record<string, string>)
                                    .final_part
                            }
                        />

                        {!canUpload && (
                            <p className="rounded-md bg-muted/50 p-2 text-body-sm text-muted-foreground">
                                Pengajuan tidak berstatus sedang PKL. Riwayat
                                bimbingan di bawah tampil sebagai arsip dan
                                tidak dapat diunggah lagi.
                            </p>
                        )}

                        <Button
                            type="button"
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
                    </CardContent>
                </Card>

                <section className="space-y-3">
                    <h2 className="text-headline-sm">Riwayat bimbingan</h2>
                    {entries.length === 0 ? (
                        <EmptyState>
                            Belum ada bimbingan. Unggah berkas pertama.
                        </EmptyState>
                    ) : (
                        <GuidanceHistory entries={entries} />
                    )}
                </section>
            </div>
        </>
    );
}

StudentGuidanceIndex.layout = {
    breadcrumbs: [{ title: copy.nav.bimbingan, href: '/bimbingan' }],
};
