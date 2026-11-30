import { Head } from '@inertiajs/react';
import { DashboardEmpty } from '@/components/dashboard-empty';
import { copy } from '@/copy';

export default function SiswaDashboard() {
    return (
        <>
            <Head title={copy.nav.beranda} />
            <div className="space-y-6">
                <div className="space-y-1">
                    <h1 className="text-headline-lg">{copy.nav.beranda}</h1>
                    <p className="text-body-md text-muted-foreground">
                        Ringkasan langkah PKL-mu.
                    </p>
                </div>

                <DashboardEmpty />
            </div>
        </>
    );
}

SiswaDashboard.layout = {
    breadcrumbs: [{ title: copy.nav.beranda, href: '/beranda' }],
};
