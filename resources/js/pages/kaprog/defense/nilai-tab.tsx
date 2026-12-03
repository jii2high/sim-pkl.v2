import { router, useForm } from '@inertiajs/react';
import { FileText, KeyRound } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import { print } from '@/routes/assessment-form';
import { finalize, release, unlock } from '@/routes/grades';
import type { GradeRow } from '@/types/grade';

function UnlockDialog({
    submissionId,
    examiner,
}: {
    submissionId: number;
    examiner: string | null;
}) {
    const [open, setOpen] = useState(false);
    const form = useForm({ unlock_reason: '' });
    const errors = form.errors as Record<string, string | undefined>;

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button" variant="outline" size="sm">
                    <KeyRound aria-hidden /> Buka kunci
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Buka kunci nilai sidang</DialogTitle>
                    <DialogDescription>
                        Nilai {examiner ?? 'penguji'} dibuka dan tautan penguji
                        diterbitkan ulang. Nilai lama tetap berlaku sampai
                        penguji submit ulang.
                    </DialogDescription>
                </DialogHeader>

                <form
                    className="space-y-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(unlock.url({ submission: submissionId }), {
                            preserveScroll: true,
                            onSuccess: () => setOpen(false),
                        });
                    }}
                >
                    <Textarea
                        value={form.data.unlock_reason}
                        onChange={(event) =>
                            form.setData('unlock_reason', event.target.value)
                        }
                        placeholder="Alasan buka kunci (minimal 10 karakter)."
                    />
                    <InputError message={errors.unlock_reason} />
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={
                                form.processing ||
                                form.data.unlock_reason.trim().length < 10
                            }
                        >
                            Buka kunci
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function ReleaseActions({ row }: { row: GradeRow }) {
    const [processing, setProcessing] = useState(false);

    const releaseSingle = (): void => {
        setProcessing(true);
        router.post(
            release.url(),
            { application_id: row.application_id },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    const releaseScope = (): void => {
        setProcessing(true);
        router.post(
            release.url(),
            {
                major_id: row.major_id,
                academic_year_id: row.academic_year_id,
            },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    return (
        <div className="flex flex-wrap gap-2">
            <Button
                type="button"
                size="sm"
                disabled={processing}
                onClick={releaseSingle}
            >
                Rilis siswa
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                disabled={processing}
                onClick={releaseScope}
            >
                Rilis semua jurusan+periode
            </Button>
        </div>
    );
}

function GradeCard({ row }: { row: GradeRow }) {
    const [processing, setProcessing] = useState(false);
    const finalized = row.final_score !== null;

    const runFinalize = (): void => {
        setProcessing(true);
        router.post(
            finalize.url({ application: row.application_id }),
            {},
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    return (
        <Card>
            <CardHeader className="gap-2">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <CardTitle className="text-base">
                            {row.student}
                        </CardTitle>
                        <p className="text-body-sm text-muted-foreground">
                            {row.classroom} · {row.major_name} ·{' '}
                            {row.academic_year_name}
                        </p>
                    </div>
                    {finalized && (
                        <div className="text-right">
                            <p className="text-title-lg font-semibold">
                                {row.final_score}
                            </p>
                            {row.is_pass !== null && (
                                <Badge
                                    variant={
                                        row.is_pass ? 'default' : 'destructive'
                                    }
                                >
                                    {row.is_pass ? 'Lulus' : 'Tidak lulus'}
                                </Badge>
                            )}
                            <p className="text-body-sm text-muted-foreground">
                                {row.released_at === null
                                    ? 'Belum dirilis'
                                    : 'Sudah dirilis'}
                            </p>
                        </div>
                    )}
                </div>
            </CardHeader>

            <CardContent className="space-y-3">
                <div className="flex flex-wrap gap-2">
                    {row.components.map((component) => (
                        <Badge
                            key={component.label}
                            variant={
                                component.present ? 'secondary' : 'outline'
                            }
                        >
                            {component.label}:{' '}
                            {component.present ? 'ada' : 'kurang'}
                        </Badge>
                    ))}
                </div>

                {row.missing.length > 0 && (
                    <p className="rounded-md border border-dashed p-3 text-body-sm text-destructive">
                        Komponen belum lengkap: {row.missing.join(', ')}.
                    </p>
                )}

                <div className="flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        size="sm"
                        variant="secondary"
                        disabled={processing || !row.can_finalize}
                        onClick={runFinalize}
                    >
                        {finalized ? 'Finalkan ulang' : 'Finalkan'}
                    </Button>

                    {finalized && row.released_at === null && (
                        <ReleaseActions row={row} />
                    )}

                    {row.unlockable.map((submission) => (
                        <UnlockDialog
                            key={submission.submission_id}
                            submissionId={submission.submission_id}
                            examiner={submission.examiner}
                        />
                    ))}

                    {row.components.map((component) => (
                        <Button
                            key={`print-${component.form_id}`}
                            asChild
                            size="sm"
                            variant="outline"
                        >
                            <a
                                href={print.url({
                                    application: row.application_id,
                                    form: component.form_id,
                                })}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <FileText aria-hidden /> Cetak{' '}
                                {component.form_title}
                            </a>
                        </Button>
                    ))}
                </div>
            </CardContent>
        </Card>
    );
}

export function NilaiTab({ rows }: { rows: GradeRow[] }) {
    if (rows.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-body-sm text-muted-foreground">
                Belum ada siswa siap dinilai.
            </p>
        );
    }

    return (
        <div className="grid gap-4">
            {rows.map((row) => (
                <GradeCard key={row.application_id} row={row} />
            ))}
        </div>
    );
}
