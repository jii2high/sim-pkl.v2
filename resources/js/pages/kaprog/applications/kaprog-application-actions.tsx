import { router, useForm } from '@inertiajs/react';
import { Check, Eye, MailX, UserMinus, X } from 'lucide-react';
import { useState } from 'react';
import { RejectDialog } from '@/components/applications/reject-dialog';
import InputError from '@/components/input-error';
import { RowActions } from '@/components/row-actions';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenuItem,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import {
    accept,
    index,
    noReply,
    rejectCompany,
    withdraw,
} from '@/routes/applications';
import { approve, reject } from '@/routes/applications/verify';
import type { KaprogApplicationRow } from '@/types/application';

type DialogKind =
    | 'reject'
    | 'accept'
    | 'reject_company'
    | 'no_reply'
    | 'withdraw'
    | null;

function AcceptDialog({
    application,
    open,
    onOpenChange,
}: {
    application: KaprogApplicationRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const form = useForm({
        override_reason: '',
        start_date: '',
        end_date: '',
    });

    const submit = (): void => {
        form.patch(accept.url(application.id), {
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
                    <DialogTitle>Terima dengan alasan</DialogTitle>
                    <DialogDescription>
                        Kuota perusahaan sudah penuh. Isi alasan penerimaan;
                        alasan tercatat di audit.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <label className="text-label-lg" htmlFor="accept-reason">
                        Alasan penerimaan
                    </label>
                    <Textarea
                        id="accept-reason"
                        value={form.data.override_reason}
                        onChange={(event) =>
                            form.setData('override_reason', event.target.value)
                        }
                        maxLength={500}
                    />
                    <InputError message={form.errors.override_reason} />
                    <div className="grid gap-2 sm:grid-cols-2">
                        <Input
                            type="date"
                            aria-label="Tanggal mulai PKL"
                            value={form.data.start_date}
                            onChange={(event) =>
                                form.setData('start_date', event.target.value)
                            }
                        />
                        <Input
                            type="date"
                            aria-label="Tanggal selesai PKL"
                            value={form.data.end_date}
                            onChange={(event) =>
                                form.setData('end_date', event.target.value)
                            }
                        />
                    </div>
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
                        disabled={form.processing}
                    >
                        {form.processing && <Spinner />} Terima dengan alasan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function RejectCompanyDialog({
    application,
    open,
    onOpenChange,
}: {
    application: KaprogApplicationRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const form = useForm({ note: '' });

    const submit = (): void => {
        form.patch(rejectCompany.url(application.id), {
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
                    <DialogTitle>
                        Tolak perusahaan {application.student.name}?
                    </DialogTitle>
                    <DialogDescription>
                        Catatan opsional (maksimal 500 karakter) akan dibaca
                        siswa.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <label className="text-label-lg" htmlFor="company-note">
                        Catatan (opsional)
                    </label>
                    <Textarea
                        id="company-note"
                        value={form.data.note}
                        onChange={(event) =>
                            form.setData('note', event.target.value)
                        }
                        maxLength={500}
                    />
                    <InputError message={form.errors.note} />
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
                        variant="destructive"
                        onClick={submit}
                        disabled={form.processing}
                    >
                        {form.processing && <Spinner />} Tolak pengajuan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function WithdrawDialog({
    application,
    open,
    onOpenChange,
}: {
    application: KaprogApplicationRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const form = useForm({ reason: '' });

    const submit = (): void => {
        form.patch(withdraw.url(application.id), {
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
                    <DialogTitle>
                        Tandai {application.student.name} mundur?
                    </DialogTitle>
                    <DialogDescription>
                        Bimbingan akan diarsipkan dan penugasan guru berakhir.
                        Alasan wajib minimal 10 karakter.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <label className="text-label-lg" htmlFor="withdraw-reason">
                        Alasan mundur
                    </label>
                    <Textarea
                        id="withdraw-reason"
                        value={form.data.reason}
                        onChange={(event) =>
                            form.setData('reason', event.target.value)
                        }
                        maxLength={500}
                    />
                    <InputError message={form.errors.reason} />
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
                        variant="destructive"
                        onClick={submit}
                        disabled={
                            form.processing ||
                            form.data.reason.trim().length < 10
                        }
                    >
                        {form.processing && <Spinner />} Tandai mundur
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function NoReplyDialog({
    application,
    open,
    onOpenChange,
}: {
    application: KaprogApplicationRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const [processing, setProcessing] = useState(false);

    const submit = (): void => {
        setProcessing(true);
        router.patch(
            noReply.url(application.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
                onSuccess: () => onOpenChange(false),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Tandai tidak ada balasan?</DialogTitle>
                    <DialogDescription>
                        Pengajuan {application.student.name} akan ditutup karena
                        perusahaan tidak membalas. Tindakan ini tercatat di
                        riwayat.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        onClick={submit}
                        disabled={processing}
                    >
                        {processing && <Spinner />} Tandai tidak ada balasan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

export function KaprogApplicationActions({
    application,
}: {
    application: KaprogApplicationRow;
}) {
    const [dialog, setDialog] = useState<DialogKind>(null);

    const openDetail = (): void => {
        router.get(
            index.url({ query: { application: application.id } }),
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    const approveNow = (): void => {
        router.patch(approve.url(application.id), {}, { preserveScroll: true });
    };

    const acceptNow = (): void => {
        if (application.quota.exceedable) {
            setDialog('accept');

            return;
        }

        router.patch(accept.url(application.id), {}, { preserveScroll: true });
    };

    return (
        <>
            <RowActions label={`Aksi untuk ${application.student.name}`}>
                <DropdownMenuItem onSelect={openDetail}>
                    <Eye aria-hidden /> Detail
                </DropdownMenuItem>

                {application.can.approve && (
                    <DropdownMenuItem onSelect={approveNow}>
                        <Check aria-hidden /> Setujui
                    </DropdownMenuItem>
                )}

                {application.can.reject && (
                    <DropdownMenuItem
                        variant="destructive"
                        onSelect={() => setDialog('reject')}
                    >
                        <X aria-hidden /> Tolak
                    </DropdownMenuItem>
                )}

                {application.can.accept && (
                    <DropdownMenuItem onSelect={acceptNow}>
                        <Check aria-hidden /> Terima
                    </DropdownMenuItem>
                )}

                {application.can.reject_company && (
                    <DropdownMenuItem
                        variant="destructive"
                        onSelect={() => setDialog('reject_company')}
                    >
                        <X aria-hidden /> Tolak perusahaan
                    </DropdownMenuItem>
                )}

                {application.can.no_reply && (
                    <DropdownMenuItem onSelect={() => setDialog('no_reply')}>
                        <MailX aria-hidden /> Tidak ada balasan
                    </DropdownMenuItem>
                )}

                {application.can.withdraw && (
                    <>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            variant="destructive"
                            onSelect={() => setDialog('withdraw')}
                        >
                            <UserMinus aria-hidden /> Tandai mundur
                        </DropdownMenuItem>
                    </>
                )}

                {application.status === 'menunggu_balasan_perusahaan' &&
                    !application.can.accept &&
                    application.can.accept_reason && (
                        <>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem disabled>
                                {application.can.accept_reason}
                            </DropdownMenuItem>
                        </>
                    )}
            </RowActions>

            {dialog === 'reject' && (
                <RejectDialog
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                    url={reject.url(application.id)}
                    title={`Tolak ${application.student.name}`}
                    description="Catatan wajib minimal 10 karakter dan akan dibaca siswa."
                />
            )}

            {dialog === 'accept' && (
                <AcceptDialog
                    application={application}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                />
            )}

            {dialog === 'reject_company' && (
                <RejectCompanyDialog
                    application={application}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                />
            )}

            {dialog === 'no_reply' && (
                <NoReplyDialog
                    application={application}
                    open
                    onOpenChange={(open) => {
                        if (!open) {
                            setDialog(null);
                        }
                    }}
                />
            )}

            {dialog === 'withdraw' && (
                <WithdrawDialog
                    application={application}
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
