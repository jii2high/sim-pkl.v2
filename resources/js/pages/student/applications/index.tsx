import { Form, Head } from '@inertiajs/react';
import { Building2, FileText, Plus } from 'lucide-react';
import { useState } from 'react';
import { ApplicationCard } from '@/components/applications/application-card';
import { CompanyPicker } from '@/components/applications/company-picker';
import { CompanyProposalDialog } from '@/components/applications/company-proposal-dialog';
import { EmptyState } from '@/components/empty-state';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { store } from '@/routes/applications';
import type {
    ApplicationListItem,
    CompanyOption,
    CompanyProposal,
} from '@/types/application';
import type { Paginated } from '@/types/content';

function ApplyDialog({ label = 'Ajukan PKL' }: { label?: string }) {
    const [open, setOpen] = useState(false);
    const [company, setCompany] = useState<CompanyOption | null>(null);

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (!next) {
                    setCompany(null);
                }
            }}
        >
            <DialogTrigger asChild>
                <Button>
                    <Plus aria-hidden /> {label}
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[85vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Ajukan PKL</DialogTitle>
                    <DialogDescription>
                        Pilih perusahaan tujuan. Pengajuan akan dikirim ke
                        Kaprog untuk diverifikasi, lalu ke wali kelas.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...store.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => {
                        setOpen(false);
                        setCompany(null);
                    }}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <p className="text-label-lg">Perusahaan</p>
                                <CompanyPicker
                                    value={company}
                                    onChange={setCompany}
                                />
                                <InputError
                                    message={errors.company_period_id}
                                />
                            </div>

                            <DialogFooter>
                                <Button
                                    type="submit"
                                    disabled={
                                        processing ||
                                        company?.company_period_id == null
                                    }
                                >
                                    {processing && <Spinner />} Kirim pengajuan
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export default function StudentApplicationsIndex({
    current,
    history,
    proposals,
    canCreate,
}: {
    current: ApplicationListItem | null;
    history: Paginated<ApplicationListItem>;
    proposals: CompanyProposal[];
    canCreate: boolean;
}) {
    return (
        <>
            <Head title={copy.nav.pengajuan} />

            <div className="space-y-8">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title={copy.nav.pengajuan}
                        description="Satu pengajuan aktif per tahun ajaran. Setelah ditolak atau dibatalkan, kamu boleh mengajukan lagi."
                    />
                    {canCreate && (
                        <div className="flex flex-wrap gap-2">
                            <ApplyDialog />
                            <CompanyProposalDialog />
                        </div>
                    )}
                </div>

                <section className="space-y-3">
                    <h2 className="text-headline-sm">Pengajuan saat ini</h2>
                    {current ? (
                        <ApplicationCard application={current} />
                    ) : (
                        <EmptyState icon={FileText} action={<ApplyDialog />}>
                            Belum ada pengajuan. Mulai dengan memilih perusahaan
                            tempat PKL.
                        </EmptyState>
                    )}
                </section>

                <section className="space-y-3">
                    <h2 className="text-headline-sm">Usulan perusahaan baru</h2>
                    {proposals.length === 0 ? (
                        <EmptyState>
                            Belum ada usulan perusahaan. Pakai “Perusahaan baru”
                            bila perusahaanmu belum ada di daftar.
                        </EmptyState>
                    ) : (
                        <div className="space-y-3">
                            {proposals.map((proposal) => (
                                <Card key={proposal.id} className="gap-0 py-0">
                                    <CardContent className="space-y-2 p-4">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <p className="flex items-center gap-2 font-medium">
                                                <Building2
                                                    className="size-4 shrink-0 text-muted-foreground"
                                                    aria-hidden
                                                />
                                                {proposal.name}
                                            </p>
                                            <Badge variant="outline">
                                                {proposal.status_label}
                                            </Badge>
                                        </div>
                                        <p className="text-body-sm text-muted-foreground">
                                            {proposal.address ??
                                                'Alamat belum diisi'}
                                        </p>
                                        <p className="text-body-sm">
                                            CP: {proposal.contact_name ?? '-'} ·{' '}
                                            {proposal.contact_phone ?? '-'}
                                        </p>
                                        {proposal.review_note && (
                                            <p className="rounded-md bg-error-container p-2 text-body-sm text-on-error-container">
                                                Catatan Hubin:{' '}
                                                {proposal.review_note}
                                            </p>
                                        )}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    )}
                </section>

                <section className="space-y-3">
                    <h2 className="text-headline-sm">Riwayat pengajuan</h2>
                    {history.data.length === 0 ? (
                        <EmptyState>Belum ada riwayat pengajuan.</EmptyState>
                    ) : (
                        <div className="grid gap-3 md:grid-cols-2">
                            {history.data.map((application) => (
                                <ApplicationCard
                                    key={application.id}
                                    application={application}
                                />
                            ))}
                        </div>
                    )}
                    <Pagination
                        pagination={history}
                        label="Halaman riwayat pengajuan"
                    />
                </section>
            </div>
        </>
    );
}

StudentApplicationsIndex.layout = {
    breadcrumbs: [{ title: copy.nav.pengajuan, href: '/pengajuan' }],
};
