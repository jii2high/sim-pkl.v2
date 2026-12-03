import { Head } from '@inertiajs/react';
import { TaskCard } from '@/components/dashboard/task-card';
import { copy } from '@/copy';
import type { DashboardProps } from '@/types/dashboard';

export default function GuruPembimbingDashboard({ tasks }: DashboardProps) {
    return (
        <>
            <Head title={copy.nav.dashboard} />
            <div className="space-y-6">
                <div className="space-y-1">
                    <h1 className="text-headline-lg">{copy.nav.dashboard}</h1>
                    <p className="text-body-md text-muted-foreground">
                        Tugas bimbingan dan penilaian yang menunggumu.
                    </p>
                </div>

                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {tasks.map((task) => (
                        <TaskCard key={task.label} task={task} />
                    ))}
                </div>
            </div>
        </>
    );
}

GuruPembimbingDashboard.layout = {
    breadcrumbs: [{ title: copy.nav.dashboard, href: '/beranda' }],
};
