import { router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { copy } from '@/copy';
import { logout } from '@/routes';
import { extend } from '@/routes/session';

const WARNING_SECONDS = 60;

/**
 * Warns one minute before `session.expiresAt` (BR-64, AC-49). Extending calls
 * POST /sesi/perpanjang and reloads only the shared session prop; leaving ends
 * the session with the normal logout route.
 */
export function SessionExpiryModal() {
    const { session } = usePage().props;
    const [open, setOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    useEffect(() => {
        if (!session?.expiresAt) {
            return;
        }

        const check = () => {
            setOpen(
                !processing &&
                    Date.now() >= session.expiresAt - WARNING_SECONDS * 1000,
            );
        };

        check();
        const timer = window.setInterval(check, 1000);

        return () => window.clearInterval(timer);
    }, [session?.expiresAt, processing]);

    // The endpoint answers 204, so there is no Inertia payload to merge:
    // refresh the shared expiry ourselves, keeping the flag up until it lands
    // so the dialog cannot flash back open against the stale timestamp.
    const keepAlive = () => {
        setProcessing(true);
        router.post(
            extend.url(),
            {},
            {
                preserveScroll: true,
                onFinish: () =>
                    router.reload({
                        only: ['session', 'notifications'],
                        onFinish: () => setProcessing(false),
                    }),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{copy.session.title}</DialogTitle>
                    <DialogDescription>
                        {copy.session.description}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        variant="outline"
                        onClick={() => router.post(logout.url())}
                    >
                        {copy.actions.keluar}
                    </Button>
                    <Button onClick={keepAlive} disabled={processing}>
                        {copy.session.extend}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
