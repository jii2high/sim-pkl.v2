import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { finished } from '@/routes/external';

/**
 * Portal landing after a verified OTP (M6.3). Task 6.4 replaces this with the
 * purpose-specific signer screen.
 */
export default function PortalHome({
    person,
}: {
    purpose: string;
    person: string | null;
}) {
    return (
        <>
            <Head title="Portal eksternal" />

            <div className="space-y-4">
                <Heading
                    title={
                        person
                            ? `Selamat datang, ${person}`
                            : 'Portal eksternal'
                    }
                    description="Tautan Anda aktif. Sesi berakhir otomatis setelah tugas selesai."
                />

                <Card>
                    <CardContent className="space-y-4 p-6 text-center">
                        <p className="text-body-md text-muted-foreground">
                            Belum ada tugas yang dapat dilakukan pada tautan
                            ini.
                        </p>
                        <Button asChild variant="outline">
                            <a href={finished.url()}>Selesai</a>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
