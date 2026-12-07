import { router, useForm } from '@inertiajs/react';
import { Download, Eye, PenLine, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { RejectDialog } from '@/components/applications/reject-dialog';
import InputError from '@/components/input-error';
import { RowActions } from '@/components/row-actions';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { approve, reject } from '@/routes/report/step2';
import type { KaprogReportRow } from '@/types/report';

function DetailDialog({
    row,
    open,
    onOpenChange,
}: {
    row: KaprogReportRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle className="flex flex-wrap items-center gap-2">
                        {row.student.name}
                        <StatusBadge status={row.status} />
                    </DialogTitle>
                    <DialogDescription>
                        {row.student.nis} · {row.classroom} · {row.company}
                    </DialogDescription>
                </DialogHeader>

                <div className="space-y-2 text-body-sm">
                    <p>
                        <span className="text-muted-foreground">
                            Tahap saat ini:{' '}
                        </span>
                        {row.step_role ?? 'Tidak ada'}
                    </p>
                    <p>
                        <span className="text-muted-foreground">Versi: </span>
                        {row.version_no === null ? '-' : `v${row.version_no}`}
                    </p>
                    {row.latest_note && (
                        <p className="rounded-md bg-error-container p-2 text-on-error-container">
                            Catatan terakhir: {row.latest_note}
                        </p>
                    )}
                    {row.file ? (
                        <div className="flex flex-wrap gap-2 pt-2">
                            <Button asChild size="sm">
                                <a
                                    href={row.file.preview_url}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Eye aria-hidden /> Lihat laporan
                                </a>
                            </Button>
                            <Button asChild size="sm" variant="outline">
                                <a href={row.file.url}>
                                    <Download aria-hidden /> Unduh
                                </a>
                            </Button>
                        </div>
                    ) : (
                        <p className="text-muted-foreground">
                            Belum ada berkas laporan.
                        </p>
                    )}
                </div>
            </DialogContent>
        </Dialog>
    );
}

function VerifyDialog({
    row,
    open,
    onOpenChange,
}: {
    row: KaprogReportRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const form = useForm({ current_password: '' });

    const submit = (): void => {
        form.patch(approve.url(row.id), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onOpenChange(false);
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Verifikasi laporan?</DialogTitle>
                    <DialogDescription>
                        Anda akan menandatangani laporan {row.student.name}.
                        Masukkan kata sandi untuk melanjutkan; tanda tangan
                        tidak dapat dibatalkan.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <label className="text-label-lg" htmlFor="verify-password">
                        Kata sandi
                    </label>
                    <Input
                        id="verify-password"
                        type="password"
                        autoComplete="current-password"
                        value={form.data.current_password}
                        onChange={(event) =>
                            form.setData('current_password', event.target.value)
                        }
                    />
                    <InputError message={form.errors.current_password} />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => onOpenChange(false)}
                        disabled={form.processing}
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        onClick={submit}
                        disabled={
                            form.processing || form.data.current_password === ''
                        }
                    >
                        {form.processing && <Spinner />} Tanda tangani
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

export function KaprogReportActions({ row }: { row: KaprogReportRow }) {
    const [dialog, setDialog] = useState<'detail' | 'reject' | 'verify' | null>(
        null,
    );

    return (
        <>
            <RowActions label={`Aksi laporan ${row.student.name}`}>
                <DropdownMenuItem onSelect={() => setDialog('detail')}>
                    <Eye aria-hidden /> Detail
                </DropdownMenuItem>
                <DropdownMenuItem onSelect={() => setDialog('reject')}>
                    <PenLine aria-hidden /> Revisi
                </DropdownMenuItem>
                <DropdownMenuItem onSelect={() => setDialog('verify')}>
                    <ShieldCheck aria-hidden /> Verifikasi
                </DropdownMenuItem>
            </RowActions>

            {dialog === 'detail' && (
                <DetailDialog
                    row={row}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                />
            )}

            {dialog === 'reject' && (
                <RejectDialog
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                    url={reject.url(row.id)}
                    title={`Minta revisi ${row.student.name}`}
                    description="Catatan wajib minimal 10 karakter dan akan dibaca siswa."
                />
            )}

            {dialog === 'verify' && (
                <VerifyDialog
                    row={row}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                />
            )}
        </>
    );
}
