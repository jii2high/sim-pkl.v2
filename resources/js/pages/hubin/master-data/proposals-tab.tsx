import { router, useForm } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import { useState } from 'react';
import { DataList, type DataColumn } from '@/components/data-list';
import InputError from '@/components/input-error';
import { RowActions } from '@/components/row-actions';
import { Badge } from '@/components/ui/badge';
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
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { approve, reject } from '@/routes/master-data/proposals';
import type { CompanyProposal } from '@/types/application';

function ApproveDialog({
    proposal,
    open,
    onOpenChange,
}: {
    proposal: CompanyProposal;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const [processing, setProcessing] = useState(false);

    const submit = (): void => {
        setProcessing(true);
        router.post(
            approve.url(proposal.id),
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
                    <DialogTitle>Setujui usulan perusahaan?</DialogTitle>
                    <DialogDescription>
                        “{proposal.name}” akan dibuat di Master Data sebagai
                        perusahaan aktif untuk tahun ajaran{' '}
                        {proposal.academic_year ?? 'berjalan'}, sehingga siswa
                        dapat mengajukan PKL ke sana.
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
                        onClick={submit}
                        disabled={processing}
                    >
                        {processing && <Spinner />} Setujui usulan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function RejectDialog({
    proposal,
    open,
    onOpenChange,
}: {
    proposal: CompanyProposal;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const form = useForm({ review_note: '' });

    const submit = (): void => {
        form.post(reject.url(proposal.id), {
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
                    <DialogTitle>Tolak usulan {proposal.name}?</DialogTitle>
                    <DialogDescription>
                        Catatan wajib minimal 10 karakter dan akan dibaca siswa.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <label className="text-label-lg" htmlFor="review-note">
                        Catatan
                    </label>
                    <Textarea
                        id="review-note"
                        value={form.data.review_note}
                        onChange={(event) =>
                            form.setData('review_note', event.target.value)
                        }
                        maxLength={500}
                    />
                    <InputError message={form.errors.review_note} />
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
                            form.data.review_note.trim().length < 10
                        }
                    >
                        {form.processing && <Spinner />} Tolak usulan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function ProposalActions({ proposal }: { proposal: CompanyProposal }) {
    const [dialog, setDialog] = useState<'approve' | 'reject' | null>(null);

    if (proposal.status !== 'menunggu') {
        return <span className="text-muted-foreground">—</span>;
    }

    return (
        <>
            <RowActions label={`Aksi usulan ${proposal.name}`}>
                <DropdownMenuItem onSelect={() => setDialog('approve')}>
                    <Check aria-hidden /> Setujui
                </DropdownMenuItem>
                <DropdownMenuItem
                    variant="destructive"
                    onSelect={() => setDialog('reject')}
                >
                    <X aria-hidden /> Tolak
                </DropdownMenuItem>
            </RowActions>

            {dialog === 'approve' && (
                <ApproveDialog
                    proposal={proposal}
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
                    proposal={proposal}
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

export function ProposalsTab({ proposals }: { proposals: CompanyProposal[] }) {
    const columns: DataColumn<CompanyProposal>[] = [
        {
            key: 'student',
            label: 'Siswa',
            render: (proposal) => (
                <div className="space-y-0.5">
                    <p className="font-medium">
                        {proposal.student?.name ?? 'Siswa'}
                    </p>
                    <p className="data-tabular text-label-sm text-muted-foreground">
                        {proposal.student?.nis ?? '-'}
                    </p>
                </div>
            ),
        },
        {
            key: 'company',
            label: 'Perusahaan',
            render: (proposal) => (
                <div className="space-y-0.5">
                    <p className="font-medium">{proposal.name}</p>
                    <p className="text-label-sm text-muted-foreground">
                        {proposal.address ?? 'Alamat belum diisi'}
                    </p>
                </div>
            ),
        },
        {
            key: 'contact',
            label: 'Kontak CP',
            render: (proposal) => (
                <div className="space-y-0.5">
                    <p>{proposal.contact_name ?? '-'}</p>
                    <p className="text-label-sm text-muted-foreground">
                        {proposal.contact_phone ?? '-'}
                    </p>
                </div>
            ),
        },
        {
            key: 'year',
            label: 'Tahun ajaran',
            render: (proposal) => proposal.academic_year ?? '-',
        },
        {
            key: 'status',
            label: 'Status',
            render: (proposal) => (
                <div className="space-y-1">
                    <Badge variant="outline">{proposal.status_label}</Badge>
                    {proposal.review_note && (
                        <p className="text-label-sm text-muted-foreground">
                            {proposal.review_note}
                        </p>
                    )}
                </div>
            ),
        },
    ];

    return (
        <DataList
            items={proposals}
            columns={columns}
            actions={(proposal) => <ProposalActions proposal={proposal} />}
            empty="Belum ada usulan perusahaan dari siswa."
        />
    );
}
