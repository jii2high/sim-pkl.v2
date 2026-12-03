import { Head } from '@inertiajs/react';
import { MetricCard } from '@/components/dashboard/metric-card';
import { StuckList } from '@/components/dashboard/stuck-list';
import { TaskCard } from '@/components/dashboard/task-card';
import { copy } from '@/copy';
import type { DashboardProps } from '@/types/dashboard';

export default function HubinDashboard({
    tasks,
    metrics,
    stuck,
}: DashboardProps) {
    return (
        <>
            <Head title={copy.nav.dashboard} />
            <div className="space-y-6">
                <div className="space-y-1">
                    <h1 className="text-headline-lg">{copy.nav.dashboard}</h1>
                    <p className="text-body-md text-muted-foreground">
                        Metrik sekolah, daftar macet, dan tugas operasional.
                    </p>
                </div>

                {metrics && (
                    <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <MetricCard
                            value={metrics.stuck}
                            label="Macet"
                            hint="Pengajuan dan laporan (M3)"
                        />
                        <MetricCard
                            value={metrics.applications['sedang_pkl'] ?? 0}
                            label="Sedang PKL"
                        />
                        <MetricCard
                            value={metrics.reports['dalam_pengesahan'] ?? 0}
                            label="Laporan dalam pengesahan"
                        />
                        <MetricCard
                            value={metrics.reports['legit'] ?? 0}
                            label="Laporan sah"
                        />
                    </section>
                )}

                <section className="space-y-2">
                    <h2 className="text-headline-sm">Kartu tugas</h2>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {tasks.map((task) => (
                            <TaskCard key={task.label} task={task} />
                        ))}
                    </div>
                </section>

                <section className="space-y-2">
                    <h2 className="text-headline-sm">Macet</h2>
                    <StuckList rows={stuck} />
                </section>
            </div>
        </>
    );
}

HubinDashboard.layout = {
    breadcrumbs: [{ title: copy.nav.dashboard, href: '/beranda' }],
};
