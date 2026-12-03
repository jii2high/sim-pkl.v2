import { Card, CardContent } from '@/components/ui/card';

/**
 * DESIGN -> Kartu metrik: a large number with a label (M3 stuck count, M6
 * per-status totals) and an optional link to the matching list.
 */
export function MetricCard({
    value,
    label,
    hint,
}: {
    value: number | string;
    label: string;
    hint?: string;
}) {
    return (
        <Card className="gap-0 py-0">
            <CardContent className="space-y-1 p-4">
                <p className="text-headline-lg font-semibold">{value}</p>
                <p className="text-body-sm font-medium">{label}</p>
                {hint && (
                    <p className="text-label-sm text-muted-foreground">
                        {hint}
                    </p>
                )}
            </CardContent>
        </Card>
    );
}
