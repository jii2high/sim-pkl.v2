import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { SignQueue } from '@/components/report/sign-queue';
import { copy } from '@/copy';
import { approve, bulk, reject } from '@/routes/report/step5';
import type { ReportQueueItem } from '@/types/report';

export default function KepsekTtdIndex({
    items,
    counts,
}: {
    items: ReportQueueItem[];
    counts: { waiting: number };
}) {
    return (
        <>
            <Head title={copy.nav.ttd} />

            <div className="space-y-4">
                <Heading
                    title={copy.nav.ttd}
                    description="Laporan akhir PKL yang menunggu tanda tangan Kepala Sekolah."
                />

                <p className="text-body-sm text-muted-foreground">
                    {counts.waiting} laporan menunggu tanda tanganmu.
                </p>

                <SignQueue
                    items={items}
                    approveUrl={(id) => approve.url(id)}
                    rejectUrl={(id) => reject.url(id)}
                    bulkUrl={bulk.url()}
                    emptyText="Tidak ada laporan yang menunggu tanda tanganmu."
                />
            </div>
        </>
    );
}

KepsekTtdIndex.layout = {
    breadcrumbs: [{ title: copy.nav.ttd, href: '/ttd' }],
};
