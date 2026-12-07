import { Head } from '@inertiajs/react';
import { MetricCard } from '@/components/dashboard/metric-card';
import { StuckList } from '@/components/dashboard/stuck-list';
import { TaskList } from '@/components/dashboard/task-list';
import { FadeIn } from '@/components/motion/fade-in';
import Heading from '@/components/heading';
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
                <Heading
                    title={copy.nav.dashboard}
                    description="Ringkasan pengajuan, plotting, dan nilai jurusan Anda."
                />

                {metrics && (
                    <section
                        aria-label="Metrik jurusan"
                        className="grid auto-rows-fr gap-3 sm:grid-cols-2 lg:grid-cols-6"
                    >
                        <div className="lg:col-span-2">
                            <FadeIn className="h-full">
                                <MetricCard
                                    emphasis
                                    value={metrics.stuck}
                                    label="Macet"
                                    hint="Pengajuan dan laporan melewati ambang hari kerja"
                                />
                            </FadeIn>
                        </div>
                        <div className="lg:col-span-2">
                            <FadeIn className="h-full" delay={0.03}>
                                <MetricCard
                                    emphasis
                                    value={
                                        metrics.applications[
                                            'menunggu_verifikasi_kaprog'
                                        ] ?? 0
                                    }
                                    label="Menunggu verifikasi"
                                    hint="Pengajuan baru di jurusanmu"
                                />
                            </FadeIn>
                        </div>
                        <div className="lg:col-span-1">
                            <FadeIn className="h-full" delay={0.06}>
                                <MetricCard
                                    value={
                                        metrics.applications[
                                            'menunggu_balasan_perusahaan'
                                        ] ?? 0
                                    }
                                    label="Menunggu balasan"
                                />
                            </FadeIn>
                        </div>
                        <div className="lg:col-span-1">
                            <FadeIn className="h-full" delay={0.09}>
                                <MetricCard
                                    value={
                                        metrics.reports['dalam_pengesahan'] ?? 0
                                    }
                                    label="Laporan dalam pengesahan"
                                />
                            </FadeIn>
                        </div>
                    </section>
                )}

                <section className="grid gap-4 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]">
                    <FadeIn className="space-y-2" delay={0.12}>
                        <h2 className="text-headline-sm">To-do</h2>
                        <TaskList tasks={tasks} />
                    </FadeIn>

                    <FadeIn className="space-y-2" delay={0.15}>
                        <h2 className="text-headline-sm">Macet</h2>
                        <StuckList rows={stuck} />
                    </FadeIn>
                </section>
            </div>
        </>
    );
}

KaprogDashboard.layout = {
    breadcrumbs: [{ title: copy.nav.dashboard, href: '/beranda' }],
};
