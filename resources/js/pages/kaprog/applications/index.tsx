import { Head, router } from '@inertiajs/react';
import { ApplicationTimeline } from '@/components/applications/application-timeline';
import { DataList, type DataColumn } from '@/components/data-list';
import Heading from '@/components/heading';
import { Pagination } from '@/components/pagination';
import { StatusBadge } from '@/components/status-badge';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { copy } from '@/copy';
import { formatDate } from '@/lib/datetime';
import { index } from '@/routes/applications';
import type {
    ApplicationDetail,
    KaprogApplicationRow,
} from '@/types/application';
import type { Paginated } from '@/types/content';
import { KaprogApplicationActions } from './kaprog-application-actions';

function DetailDialog({ selected }: { selected: ApplicationDetail | null }) {
    if (selected === null) {
        return null;
    }

    const close = (): void => {
        router.get(index.url(), {}, { preserveScroll: true });
    };

    const quotaFull = selected.quota.filled >= selected.quota.quota;

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) {
                    close();
                }
            }}
        >
            <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle className="flex flex-wrap items-center gap-2">
                        {selected.student.name}
                        <StatusBadge status={selected.status} />
                    </DialogTitle>
                    <DialogDescription>
                        {selected.student.nis} · {selected.classroom.name} ·{' '}
                        {selected.major.name}
                    </DialogDescription>
                </DialogHeader>

                <div className="space-y-4">
                    <section className="space-y-1">
                        <p className="text-label-lg">Perusahaan</p>
                        <p className="text-body-sm">{selected.company.name}</p>
                        <p className="text-body-sm text-muted-foreground">
                            {selected.company.address ?? 'Alamat belum diisi'}
                        </p>
                        <p className="text-body-sm">
                            CP: {selected.company.contact_name ?? '-'} ·{' '}
                            {selected.company.contact_phone ?? '-'}
                        </p>
                        <p className="text-body-sm text-muted-foreground">
                            Kuota terisi {selected.quota.filled} dari{' '}
                            {selected.quota.quota}
                            {quotaFull ? ' (penuh)' : ''}
                        </p>
                        {selected.submitted_at && (
                            <p className="text-body-sm text-muted-foreground">
                                Dikirim {formatDate(selected.submitted_at)}
                            </p>
                        )}
                    </section>

                    {selected.company_reply.view_url && (
                        <a
                            href={selected.company_reply.view_url}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex text-body-sm font-medium text-primary underline"
                        >
                            Lihat surat balasan
                        </a>
                    )}

                    {selected.last_rejection_note && (
                        <p className="rounded-md bg-error-container p-2 text-body-sm text-on-error-container">
                            Catatan terakhir: {selected.last_rejection_note}
                        </p>
                    )}

                    <section className="space-y-1">
                        <p className="text-label-lg">Riwayat</p>
                        <ApplicationTimeline histories={selected.histories} />
                    </section>
                </div>
            </DialogContent>
        </Dialog>
    );
}

export default function KaprogApplicationsIndex({
    applications,
    selected,
    pendingCount,
}: {
    applications: Paginated<KaprogApplicationRow>;
    selected: ApplicationDetail | null;
    pendingCount: number;
}) {
    const columns: DataColumn<KaprogApplicationRow>[] = [
        {
            key: 'student',
            label: 'Nama',
            render: (row) => (
                <span className="font-medium">{row.student.name}</span>
            ),
        },
        {
            key: 'nis',
            label: 'NIS',
            render: (row) => (
                <span className="data-tabular">{row.student.nis}</span>
            ),
        },
        {
            key: 'classroom',
            label: 'Kelas',
            render: (row) => row.classroom.name,
        },
        {
            key: 'company',
            label: 'Perusahaan',
            render: (row) => row.company.name,
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => <StatusBadge status={row.status} />,
        },
    ];

    return (
        <>
            <Head title={copy.nav.pengajuan} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.pengajuan}
                    description="Satu daftar pengajuan jurusanmu: verifikasi, penerimaan, dan status lanjutannya."
                />

                <p className="text-body-sm text-muted-foreground">
                    {pendingCount > 0
                        ? `${pendingCount} pengajuan menunggu verifikasimu.`
                        : 'Tidak ada pengajuan yang menunggu verifikasi.'}
                </p>

                <DataList
                    items={applications.data}
                    columns={columns}
                    actions={(row) => (
                        <KaprogApplicationActions application={row} />
                    )}
                    empty="Belum ada pengajuan pada jurusanmu."
                />

                <Pagination
                    pagination={applications}
                    label="Halaman pengajuan"
                />

                <DetailDialog selected={selected} />
            </div>
        </>
    );
}

KaprogApplicationsIndex.layout = {
    breadcrumbs: [{ title: copy.nav.pengajuan, href: '/pengajuan' }],
};
