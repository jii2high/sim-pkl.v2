import { Head } from '@inertiajs/react';
import { DashboardEmpty } from '@/components/dashboard-empty';
import { copy } from '@/copy';

export default function WaliKelasDashboard() {
    return (
        <>
            <Head title={copy.nav.dashboard} />
            <div className="space-y-6">
                <div className="space-y-1">
                    <h1 className="text-headline-lg">{copy.nav.dashboard}</h1>
                    <p className="text-body-md text-muted-foreground">
                        Ringkasan kelas yang Anda dampingi.
                    </p>
                </div>

                <DashboardEmpty />
            </div>
        </>
    );
}

WaliKelasDashboard.layout = {
    breadcrumbs: [{ title: copy.nav.dashboard, href: '/beranda' }],
};
