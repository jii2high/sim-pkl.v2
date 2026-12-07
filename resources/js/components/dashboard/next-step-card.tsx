import { Link } from '@inertiajs/react';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import type { NextStep } from '@/types/dashboard';

/**
 * DESIGN -> Kartu "Langkah kamu sekarang": the hero card on the student Beranda
 * — the status in plain language, what to do, and one action.
 */
export function NextStepCard({ step }: { step: NextStep }) {
    return (
        <Card className="gap-0 py-0">
            <CardContent className="space-y-3 p-5">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="text-label-sm text-muted-foreground">
                        Langkah kamu sekarang
                    </p>
                    {step.status && <StatusBadge status={step.status} />}
                </div>
                <div className="space-y-1">
                    <p className="text-headline-md font-semibold">
                        {step.title}
                    </p>
                    <p className="text-body-sm text-muted-foreground">
                        {step.description}
                    </p>
                </div>
                <Button asChild>
                    <Link href={step.actionHref}>{step.actionLabel}</Link>
                </Button>
            </CardContent>
        </Card>
    );
}
