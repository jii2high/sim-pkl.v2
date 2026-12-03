import { Head } from '@inertiajs/react';
import { MetricCard } from '@/components/dashboard/metric-card';
import { StuckList } from '@/components/dashboard/stuck-list';
import { TaskCard } from '@/components/dashboard/task-card';
import { copy } from '@/copy';
import type { DashboardProps } from '@/types/dashboard';

export default function KaprogDashboard({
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
                        Ringkasan pengajuan, plotting, dan nilai jurusan Anda.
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
                            value={
                                metrics.applications[
                                    'menunggu_verifikasi_kaprog'
                                ] ?? 0
                            }
                            label="Menunggu verifikasi"
                        />
                        <MetricCard
                            value={
                                metrics.applications[
                                    'menunggu_balasan_perusahaan'
                                ] ?? 0
                            }
                            label="Menunggu balasan"
                        />
                        <MetricCard
                            value={metrics.reports['dalam_pengesahan'] ?? 0}
                            label="Laporan dalam pengesahan"
                        />
                    </section>
                )}

                <section className="space-y-2">
                    <h2 className="text-headline-sm">Kartu tugas</h2>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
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

KaprogDashboard.layout = {
    breadcrumbs: [{ title: copy.nav.dashboard, href: '/beranda' }],
};
