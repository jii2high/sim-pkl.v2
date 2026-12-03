import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { copy } from '@/copy';
import type { ReportMonitoringRow, ReportQueueItem } from '@/types/report';
import { AntreanTtdTab } from './antrean-ttd-tab';
import { MonitoringTab } from './monitoring-tab';

const TABS = [
    { key: 'antrean', label: 'Antrean TTD 2' },
    { key: 'monitoring', label: 'Monitoring' },
];

export default function KaprogReportIndex({
    tab,
    items,
    counts,
    monitoring,
}: {
    tab: string;
    items: ReportQueueItem[];
    counts: { waiting: number };
    monitoring: ReportMonitoringRow[];
}) {
    const active = TABS.some((item) => item.key === tab) ? tab : 'antrean';

    return (
        <>
            <Head title={copy.nav.laporan} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.laporan}
                    description="Antrean tanda tangan langkah 2 (Kaprog) dan monitoring laporan siswa jurusanmu."
                />

                <nav className="flex flex-wrap gap-2" aria-label="Tab Laporan">
                    {TABS.map((item) => (
                        <Link
                            key={item.key}
                            href={`/laporan?tab=${item.key}`}
                            preserveScroll
                            className={
                                item.key === active
                                    ? 'rounded-md border border-primary bg-primary px-3 py-1.5 text-label-md text-primary-foreground'
                                    : 'rounded-md border px-3 py-1.5 text-label-md text-muted-foreground'
                            }
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>

                {active === 'antrean' ? (
                    <>
                        <p className="text-body-sm text-muted-foreground">
                            {counts.waiting} laporan menunggu tanda tanganmu.
                        </p>
                        <AntreanTtdTab items={items} />
                    </>
                ) : (
                    <MonitoringTab rows={monitoring} />
                )}
            </div>
        </>
    );
}

KaprogReportIndex.layout = {
    breadcrumbs: [{ title: copy.nav.laporan, href: '/laporan' }],
};
