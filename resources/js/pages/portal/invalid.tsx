import { Head } from '@inertiajs/react';
import { ShieldQuestion } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';

/**
 * Neutral screen for an unknown, revoked, expired, or failed-OTP link (AC-81).
 */
export default function PortalInvalid() {
    return (
        <>
            <Head title="Tautan tidak valid" />

            <Card>
                <CardContent className="space-y-3 p-8 text-center">
                    <ShieldQuestion
                        className="mx-auto size-12 text-muted-foreground"
                        aria-hidden
                    />
                    <h1 className="text-headline-md">Tautan tidak valid</h1>
                    <p className="text-body-md text-muted-foreground">
                        Tautan ini tidak dapat digunakan. Hubungi pihak sekolah
                        untuk meminta tautan baru.
                    </p>
                </CardContent>
            </Card>
        </>
    );
}
