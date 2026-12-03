import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { copy } from '@/copy';
import type { AcademicYearOption, AuditLogRow, Paginated } from '@/types/audit';
import { AuditLogTab } from './audit-log-tab';
import { EksporAkreditasiTab } from './ekspor-akreditasi-tab';

const TABS = [
    { key: 'ekspor', label: 'Ekspor Akreditasi', href: '/laporan' },
    { key: 'audit', label: 'Audit Log', href: '/laporan/audit' },
];

export default function HubinReportIndex({
    tab,
    academicYears,
    logs,
    actions,
    filters,
}: {
    tab: string;
    academicYears: AcademicYearOption[];
    logs: Paginated<AuditLogRow>;
    actions: string[];
    filters: {
        q: string;
        action: string;
        from: string;
        to: string;
        actor_user_id: string;
    };
}) {
    const active = tab === 'audit' ? 'audit' : 'ekspor';

    return (
        <>
            <Head title={copy.nav.laporan} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.laporan}
                    description="Ekspor akreditasi per tahun ajaran dan audit log sekolah."
                />

                <nav
                    className="flex flex-wrap gap-2"
                    aria-label="Tab Laporan Hubin"
                >
                    {TABS.map((item) => (
                        <Link
                            key={item.key}
                            href={item.href}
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

                {active === 'ekspor' ? (
                    <EksporAkreditasiTab academicYears={academicYears} />
                ) : (
                    <AuditLogTab
                        logs={logs}
                        actions={actions}
                        filters={filters}
                    />
                )}
            </div>
        </>
    );
}

HubinReportIndex.layout = {
    breadcrumbs: [{ title: copy.nav.laporan, href: '/laporan' }],
};
