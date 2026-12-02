import { SignQueue } from '@/components/report/sign-queue';
import { approve, bulk, reject } from '@/routes/report/step2';
import type { ReportQueueItem } from '@/types/report';

export function AntreanTtdTab({ items }: { items: ReportQueueItem[] }) {
    return (
        <SignQueue
            items={items}
            approveUrl={(id) => approve.url(id)}
            rejectUrl={(id) => reject.url(id)}
            bulkUrl={bulk.url()}
            emptyText="Tidak ada laporan yang menunggu tanda tanganmu."
        />
    );
}
