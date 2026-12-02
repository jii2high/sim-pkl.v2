import { Link, router, useForm } from '@inertiajs/react';
import { UserRound } from 'lucide-react';
import { useState } from 'react';
import { ApplicationTimeline } from '@/components/applications/application-timeline';
import { QuotaIndicator } from '@/components/applications/quota-indicator';
import InputError from '@/components/input-error';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
import {
    accept,
    noReply,
    rejectCompany,
    withdraw,
} from '@/routes/applications';
import { update as updateDates } from '@/routes/applications/dates';
import type {
    AcceptanceCard as CardData,
    ApplicationDetail,
} from '@/types/application';
import type { Paginated } from '@/types/content';
import { PenerimaanCard } from './penerimaan-card';

function PklDatesEditor({ application }: { application: ApplicationDetail }) {
    const form = useForm({
        start_date: application.pkl_dates.start ?? '',
        end_date: application.pkl_dates.end ?? '',
    });

    return (
        <form
            className="space-y-2"
            onSubmit={(event) => {
                event.preventDefault();
                form.patch(updateDates.url(application.id), {
                    preserveScroll: true,
                });
            }}
        >
            <p className="text-label-lg">Tanggal PKL</p>
            <div className="grid gap-2 sm:grid-cols-2">
                <div className="grid gap-1">
                    <label className="text-body-sm" htmlFor="pkl-start">
                        Mulai
                    </label>
                    <Input
                        id="pkl-start"
                        type="date"
                        value={form.data.start_date}
                        onChange={(event) =>
                            form.setData('start_date', event.target.value)
                        }
                    />
                </div>
                <div className="grid gap-1">
                    <label className="text-body-sm" htmlFor="pkl-end">
                        Selesai
                    </label>
                    <Input
                        id="pkl-end"
                        type="date"
                        value={form.data.end_date}
                        onChange={(event) =>
                            form.setData('end_date', event.target.value)
                        }
                    />
                </div>
            </div>
            <InputError message={form.errors.end_date} />
            <Button type="submit" size="sm" disabled={form.processing}>
                {form.processing && <Spinner />} Simpan tanggal
            </Button>
        </form>
    );
}

export function PenerimaanTab({
    acceptance,
    selected,
}: {
    acceptance: Paginated<CardData> | null;
    selected: ApplicationDetail | null;
}) {
    const [acceptTarget, setAcceptTarget] = useState<CardData | null>(null);
    const [rejectTarget, setRejectTarget] = useState<CardData | null>(null);
    const [withdrawTarget, setWithdrawTarget] = useState<CardData | null>(null);

    const acceptForm = useForm({
        override_reason: '',
        start_date: '',
        end_date: '',
    });
    const withdrawForm = useForm({ reason: '' });
    const rejectForm = useForm({ note: '' });

    const startAccept = (application: CardData): void => {
        if (!application.quota.exceedable) {
            router.patch(
                accept.url(application.id),
                {},
                { preserveScroll: true },
            );

            return;
        }

        acceptForm.reset();
        acceptForm.clearErrors();
        setAcceptTarget(application);
    };

    const startWithdraw = (application: CardData): void => {
        withdrawForm.reset();
        withdrawForm.clearErrors();
        setWithdrawTarget(application);
    };

    const confirmNoReply = (application: CardData): void => {
        if (
            !window.confirm(
                'Tandai pengajuan ini tidak ada balasan? Pengajuan akan ditutup.',
            )
        ) {
            return;
        }

        router.patch(noReply.url(application.id), {}, { preserveScroll: true });
    };

    const submitAccept = (): void => {
        if (acceptTarget === null) {
            return;
        }

        acceptForm.patch(accept.url(acceptTarget.id), {
            preserveScroll: true,
            onSuccess: () => {
                setAcceptTarget(null);
                acceptForm.reset();
            },
        });
    };

    const submitWithdraw = (): void => {
        if (withdrawTarget === null) {
            return;
        }

        withdrawForm.patch(withdraw.url(withdrawTarget.id), {
            preserveScroll: true,
            onSuccess: () => {
                setWithdrawTarget(null);
                withdrawForm.reset();
            },
        });
    };

    const submitReject = (): void => {
        if (rejectTarget === null) {
            return;
        }

        rejectForm.patch(rejectCompany.url(rejectTarget.id), {
            preserveScroll: true,
            onSuccess: () => {
                setRejectTarget(null);
                rejectForm.reset();
            },
        });
    };

    if (acceptance === null) {
        return (
            <p className="text-body-sm text-muted-foreground">
                Belum ada pengajuan pada tahap penerimaan.
            </p>
        );
    }

    return (
        <div className="space-y-4">
            <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <div className="space-y-3">
                    {acceptance.data.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                            Belum ada pengajuan yang menunggu penerimaan.
                        </p>
                    ) : (
                        acceptance.data.map((application) => (
                            <PenerimaanCard
                                key={application.id}
                                application={application}
                                active={selected?.id === application.id}
                                onAccept={startAccept}
                                onReject={setRejectTarget}
                                onNoReply={confirmNoReply}
                                onWithdraw={startWithdraw}
                            />
                        ))
                    )}

                    {acceptance.meta.last_page > 1 && (
                        <nav
                            aria-label="Halaman penerimaan"
                            className="flex flex-wrap items-center justify-center gap-1"
                        >
                            {acceptance.meta.links.map((link) =>
                                link.url === null ? (
                                    <span
                                        key={link.label}
                                        className="min-h-touch px-3 py-2 text-body-sm text-muted-foreground"
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                ) : (
                                    <Button
                                        key={link.label}
                                        asChild
                                        variant={
                                            link.active ? 'default' : 'outline'
                                        }
                                        size="sm"
                                    >
                                        <Link
                                            href={link.url}
                                            preserveScroll
                                            dangerouslySetInnerHTML={{
                                                __html: link.label,
                                            }}
                                        />
                                    </Button>
                                ),
                            )}
                        </nav>
                    )}
                </div>

                <Card className="h-fit gap-3 py-4">
                    <CardHeader className="px-4">
                        <CardTitle className="text-base">
                            {selected ? 'Detail penerimaan' : 'Pilih pengajuan'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4 px-4">
                        {selected === null ? (
                            <p className="text-body-sm text-muted-foreground">
                                Pilih salah satu kartu untuk melihat riwayat,
                                kuota, dan tanggal PKL.
                            </p>
                        ) : (
                            <>
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <p className="flex items-center gap-2 font-medium">
                                            <UserRound
                                                className="size-4 text-muted-foreground"
                                                aria-hidden
                                            />
                                            {selected.student.name}
                                        </p>
                                        <StatusBadge status={selected.status} />
                                    </div>
                                    <p className="text-body-sm text-muted-foreground">
                                        {selected.student.nis} ·{' '}
                                        {selected.classroom.name}
                                    </p>
                                    <p className="text-body-sm">
                                        {selected.company.name}
                                    </p>
                                    <QuotaIndicator
                                        filled={selected.quota.filled}
                                        quota={selected.quota.quota}
                                    />
                                </div>

                                {selected.pkl_dates.can_edit && (
                                    <PklDatesEditor application={selected} />
                                )}

                                <div className="space-y-1">
                                    <p className="text-label-lg">Riwayat</p>
                                    <ApplicationTimeline
                                        histories={selected.histories}
                                    />
                                </div>
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Dialog
                open={acceptTarget !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setAcceptTarget(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {copy.penerimaan.overrideTitle}
                        </DialogTitle>
                        <DialogDescription>
                            Kuota perusahaan sudah penuh. Isi alasan penerimaan;
                            alasan tercatat di audit.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <label className="text-label-lg" htmlFor="override">
                            Alasan penerimaan
                        </label>
                        <Textarea
                            id="override"
                            value={acceptForm.data.override_reason}
                            onChange={(event) =>
                                acceptForm.setData(
                                    'override_reason',
                                    event.target.value,
                                )
                            }
                            maxLength={500}
                        />
                        <InputError
                            message={acceptForm.errors.override_reason}
                        />
                        <div className="grid gap-2 sm:grid-cols-2">
                            <Input
                                type="date"
                                aria-label="Tanggal mulai PKL"
                                value={acceptForm.data.start_date}
                                onChange={(event) =>
                                    acceptForm.setData(
                                        'start_date',
                                        event.target.value,
                                    )
                                }
                            />
                            <Input
                                type="date"
                                aria-label="Tanggal selesai PKL"
                                value={acceptForm.data.end_date}
                                onChange={(event) =>
                                    acceptForm.setData(
                                        'end_date',
                                        event.target.value,
                                    )
                                }
                            />
                        </div>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => setAcceptTarget(null)}
                            disabled={acceptForm.processing}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            onClick={submitAccept}
                            disabled={acceptForm.processing}
                        >
                            {acceptForm.processing && <Spinner />} Terima dengan
                            alasan
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog
                open={withdrawTarget !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setWithdrawTarget(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {copy.penerimaan.withdrawTitle}
                        </DialogTitle>
                        <DialogDescription>
                            Bimbingan akan diarsipkan dan penugasan guru
                            berakhir. Alasan wajib minimal 10 karakter.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <label
                            className="text-label-lg"
                            htmlFor="alasan-mundur"
                        >
                            Alasan mundur
                        </label>
                        <Textarea
                            id="alasan-mundur"
                            value={withdrawForm.data.reason}
                            onChange={(event) =>
                                withdrawForm.setData(
                                    'reason',
                                    event.target.value,
                                )
                            }
                            maxLength={500}
                        />
                        <InputError message={withdrawForm.errors.reason} />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => setWithdrawTarget(null)}
                            disabled={withdrawForm.processing}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={submitWithdraw}
                            disabled={
                                withdrawForm.processing ||
                                withdrawForm.data.reason.trim().length < 10
                            }
                        >
                            {withdrawForm.processing && <Spinner />} Tandai
                            mundur
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog
                open={rejectTarget !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setRejectTarget(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {rejectTarget
                                ? `Tolak ${rejectTarget.student.name}`
                                : 'Tolak oleh perusahaan'}
                        </DialogTitle>
                        <DialogDescription>
                            Catatan opsional (maksimal 500 karakter) akan dibaca
                            siswa.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <label
                            className="text-label-lg"
                            htmlFor="catatan-tolak"
                        >
                            Catatan (opsional)
                        </label>
                        <Textarea
                            id="catatan-tolak"
                            value={rejectForm.data.note}
                            onChange={(event) =>
                                rejectForm.setData('note', event.target.value)
                            }
                            maxLength={500}
                        />
                        <InputError message={rejectForm.errors.note} />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => setRejectTarget(null)}
                            disabled={rejectForm.processing}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={submitReject}
                            disabled={rejectForm.processing}
                        >
                            {rejectForm.processing && <Spinner />} Tolak
                            pengajuan
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
