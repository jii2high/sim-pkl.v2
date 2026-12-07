import { Card, CardContent } from '@/components/ui/card';
import { cn } from '@/lib/utils';

/**
 * DESIGN -> Kartu metrik: a large number with a label (M3 stuck count, M6
 * per-status totals). `emphasis` gives the bento grid its one or two anchors.
 */
export function MetricCard({
    value,
    label,
    hint,
    emphasis = false,
}: {
    value: number | string;
    label: string;
    hint?: string;
    emphasis?: boolean;
}) {
    return (
        <Card
            className={cn(
                'h-full gap-0 py-0',
                emphasis &&
                    'border-primary/30 bg-primary-container text-on-primary-container',
            )}
        >
            <CardContent className="flex h-full flex-col justify-start gap-1 p-4">
                <p
                    className={cn(
                        'font-semibold',
                        emphasis ? 'text-headline-display' : 'text-headline-lg',
                    )}
                >
                    {value}
                </p>
                <div className="space-y-0.5">
                    <p className="text-body-sm font-medium">{label}</p>
                    {hint && (
                        <p
                            className={cn(
                                'text-label-sm',
                                emphasis
                                    ? 'text-on-primary-container/80'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {hint}
                        </p>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}
