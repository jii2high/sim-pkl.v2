import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { copy } from '@/copy';
import type { ReportQueueItem } from '@/types/report';
import { AntreanTtdTab } from './antrean-ttd-tab';

export default function KaprogReportIndex({
    items,
    counts,
}: {
    items: ReportQueueItem[];
    counts: { waiting: number };
}) {
    return (
        <>
            <Head title={copy.nav.laporan} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.laporan}
                    description="Antrean tanda tangan langkah 2 (Kaprog) dan monitoring laporan siswa jurusanmu."
                />

                <p className="text-body-sm text-muted-foreground">
                    {counts.waiting} laporan menunggu tanda tanganmu.
                </p>

                <AntreanTtdTab items={items} />
            </div>
        </>
    );
}

KaprogReportIndex.layout = {
    breadcrumbs: [{ title: copy.nav.laporan, href: '/laporan' }],
};
