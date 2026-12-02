import { Head } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';

/**
 * AC-51: shown after the external session ends.
 */
export default function PortalFinished() {
    return (
        <>
            <Head title="Selesai" />

            <Card>
                <CardContent className="space-y-3 p-8 text-center">
                    <CheckCircle2
                        className="mx-auto size-12 text-success"
                        aria-hidden
                    />
                    <h1 className="text-headline-md">Selesai</h1>
                    <p className="text-body-md text-muted-foreground">
                        Tugas Anda pada portal ini sudah selesai dan sesi telah
                        berakhir. Anda boleh menutup halaman ini.
                    </p>
                </CardContent>
            </Card>
        </>
    );
}
