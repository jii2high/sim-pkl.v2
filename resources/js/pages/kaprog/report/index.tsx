import { Head } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';
import { DataList, type DataColumn } from '@/components/data-list';
import Heading from '@/components/heading';
import { Pagination } from '@/components/pagination';
import { StatusBadge } from '@/components/status-badge';
import { copy } from '@/copy';
import type { KaprogReportRow } from '@/types/report';
import type { Paginated } from '@/types/content';
import { KaprogReportActions } from './kaprog-report-actions';

export default function KaprogReportIndex({
    rows,
    waitingCount,
}: {
    rows: Paginated<KaprogReportRow>;
    waitingCount: number;
}) {
    const columns: DataColumn<KaprogReportRow>[] = [
        {
            key: 'student',
            label: 'Siswa',
            render: (row) => (
                <div className="space-y-0.5">
                    <p className="font-medium">{row.student.name}</p>
                    <p className="data-tabular text-label-sm text-muted-foreground">
                        {row.student.nis} · {row.classroom}
                    </p>
                </div>
            ),
        },
        {
            key: 'company',
            label: 'Perusahaan',
            render: (row) => row.company,
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <div className="space-y-1">
                    {row.step_role && (
                        <p className="text-label-sm text-muted-foreground">
                            {row.step_role}
                        </p>
                    )}
                    <StatusBadge status={row.status} />
                    {row.stuck && (
                        <p className="flex items-center gap-1 text-label-sm text-warning">
                            <AlertTriangle className="size-3.5" aria-hidden />
                            Macet
                        </p>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={copy.nav.laporan} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.laporan}
                    description="Semua laporan jurusanmu. Hanya laporan di langkah 2 yang bisa diverifikasi dari sini."
                />

                <p className="text-body-sm text-muted-foreground">
                    {waitingCount > 0
                        ? `${waitingCount} laporan menunggu verifikasimu.`
                        : 'Tidak ada laporan yang menunggu verifikasimu.'}
                </p>

                <DataList
                    items={rows.data}
                    columns={columns}
                    actions={(row) =>
                        row.can_review ? (
                            <KaprogReportActions row={row} />
                        ) : (
                            <span className="text-muted-foreground">—</span>
                        )
                    }
                    empty="Belum ada laporan pada jurusanmu."
                />

                <Pagination pagination={rows} label="Halaman laporan" />
            </div>
        </>
    );
}

KaprogReportIndex.layout = {
    breadcrumbs: [{ title: copy.nav.laporan, href: '/laporan' }],
};
