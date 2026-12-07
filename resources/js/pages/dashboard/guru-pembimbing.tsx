import { Head } from '@inertiajs/react';
import { TaskCard } from '@/components/dashboard/task-card';
import Heading from '@/components/heading';
import { copy } from '@/copy';
import type { DashboardProps } from '@/types/dashboard';

export default function GuruPembimbingDashboard({ tasks }: DashboardProps) {
    return (
        <>
            <Head title={copy.nav.dashboard} />
            <div className="space-y-6">
                <Heading
                    title={copy.nav.dashboard}
                    description="Tugas bimbingan dan penilaian yang menunggumu."
                />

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
