import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { copy } from '@/copy';
import type { ReportQueueItem } from '@/types/report';

export default function KepsekRiwayatIndex({
    items,
}: {
    items: ReportQueueItem[];
}) {
    return (
        <>
            <Head title={copy.nav.riwayat} />

            <div className="space-y-4">
                <Heading
                    title={copy.nav.riwayat}
                    description="Laporan yang sudah sah (legit) melalui lima tanda tangan."
                />

                {items.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Belum ada laporan yang sah.
                    </p>
                ) : (
                    <div className="space-y-3">
                        {items.map((item) => (
                            <Card key={item.id} className="gap-2 py-4">
                                <CardHeader className="px-4">
                                    <CardTitle className="text-base">
                                        {item.student.name}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="px-4 text-body-sm text-muted-foreground">
                                    {item.student.nis} · {item.classroom} ·{' '}
                                    {item.major} · {item.company}
                                    <span className="block">
                                        Versi final:{' '}
                                        {item.version_no !== null
                                            ? `v${item.version_no}`
                                            : '-'}
                                    </span>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

KepsekRiwayatIndex.layout = {
    breadcrumbs: [{ title: copy.nav.riwayat, href: '/riwayat' }],
};
