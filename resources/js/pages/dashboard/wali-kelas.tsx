import { Head, Link } from '@inertiajs/react';
import { TaskCard } from '@/components/dashboard/task-card';
import { Card, CardContent } from '@/components/ui/card';
import { copy } from '@/copy';
import type { DashboardProps } from '@/types/dashboard';

const STAGE_LABELS: Record<string, string> = {
    draft_verifikasi: 'Draft & Verifikasi',
    menunggu_ttd_walas: 'Menunggu TTD Walas',
    surat_balasan: 'Surat & Balasan',
    sedang_pkl: 'Sedang PKL',
    selesai: 'Selesai',
    tidak_berlanjut: 'Tidak berlanjut',
};

export default function WaliKelasDashboard({
    tasks,
    stageCounts,
}: DashboardProps) {
    return (
        <>
            <Head title={copy.nav.dashboard} />
            <div className="space-y-6">
                <div className="space-y-1">
                    <h1 className="text-headline-lg">{copy.nav.dashboard}</h1>
                    <p className="text-body-md text-muted-foreground">
                        Antrean gate dan sebaran siswa kelasmu.
                    </p>
                </div>

                <div className="grid gap-3 sm:grid-cols-2">
                    {tasks.map((task) => (
                        <TaskCard key={task.label} task={task} />
                    ))}
                </div>

                <section className="space-y-2">
                    <h2 className="text-headline-sm">Siswa per tahap</h2>
                    <Card className="gap-0 py-0">
                        <CardContent className="grid gap-2 p-4 sm:grid-cols-2 lg:grid-cols-3">
                            {Object.entries(STAGE_LABELS).map(
                                ([stage, label]) => (
                                    <Link
                                        key={stage}
                                        href={`/monitoring?stage=${stage}`}
                                        className="flex items-center justify-between gap-2 rounded-md border px-3 py-2 text-body-sm"
                                    >
                                        <span>{label}</span>
                                        <span className="font-semibold">
                                            {stageCounts[stage] ?? 0}
                                        </span>
                                    </Link>
                                ),
                            )}
                        </CardContent>
                    </Card>
                </section>
            </div>
        </>
    );
}

WaliKelasDashboard.layout = {
    breadcrumbs: [{ title: copy.nav.dashboard, href: '/beranda' }],
};
