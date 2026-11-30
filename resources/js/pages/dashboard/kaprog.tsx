import { Head } from '@inertiajs/react';
import { DashboardEmpty } from '@/components/dashboard-empty';
import { copy } from '@/copy';

export default function KaprogDashboard() {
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

                <DashboardEmpty />
            </div>
        </>
    );
}

KaprogDashboard.layout = {
    breadcrumbs: [{ title: copy.nav.dashboard, href: '/beranda' }],
};
