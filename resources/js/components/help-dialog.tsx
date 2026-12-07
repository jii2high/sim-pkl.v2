import { Link } from '@inertiajs/react';
import { HelpCircle } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { pklJourney } from '@/lib/pkl-journey';

/**
 * The student help entry in the topbar: the whole PKL journey in one dialog,
 * so the Beranda does not have to carry an FAQ block.
 */
export function HelpDialog() {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label="Bantuan alur PKL"
                    className="min-h-touch min-w-touch"
                >
                    <HelpCircle aria-hidden />
                </Button>
            </DialogTrigger>

            <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        Cara PKL dari pengajuan sampai nilai
                    </DialogTitle>
                    <DialogDescription>
                        Tujuh tahap yang kamu lalui. Ketuk tahap untuk membuka
                        halamannya.
                    </DialogDescription>
                </DialogHeader>

                <ol className="space-y-3">
                    {pklJourney.map((step, index) => (
                        <li key={step.id} className="flex items-start gap-3">
                            <span className="flex size-6 shrink-0 items-center justify-center rounded-full border text-label-sm text-muted-foreground">
                                {index + 1}
                            </span>
                            <div className="min-w-0 space-y-0.5">
                                <Link
                                    href={step.href}
                                    onClick={() => setOpen(false)}
                                    className="text-body-sm font-medium hover:underline"
                                >
                                    {step.title}
                                </Link>
                                <p className="text-label-sm text-muted-foreground">
                                    {step.description}
                                </p>
                            </div>
                        </li>
                    ))}
                </ol>
            </DialogContent>
        </Dialog>
    );
}
