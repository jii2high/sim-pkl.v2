import { AlertTriangle } from 'lucide-react';
import { StatusBadge } from '@/components/status-badge';
import { cn } from '@/lib/utils';

/**
 * DESIGN -> Indikator kuota: "Terisi X dari N" with a segmented bar. The quota
 * only warns in M3 (BR-02); acceptance stays with the Kaprog.
 */
export function QuotaIndicator({
    filled,
    quota,
    className,
}: {
    filled: number;
    quota: number;
    className?: string;
}) {
    const segments = Math.max(quota, 1);
    const over = filled > quota;
    const full = filled >= quota;

    return (
        <div className={cn('space-y-1.5', className)}>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-body-sm text-muted-foreground">
                    Terisi {filled} dari {quota}
                </p>
                {full && (
                    <StatusBadge
                        status="quota_exceeded"
                        label="Melebihi kuota"
                    />
                )}
            </div>

            <div
                className="flex gap-0.5"
                role="img"
                aria-label={`Kuota terisi ${filled} dari ${quota}`}
            >
                {Array.from({ length: segments }, (_, index) => (
                    <span
                        key={index}
                        className={cn(
                            'h-2 flex-1 rounded-full',
                            index < filled
                                ? over
                                    ? 'bg-warning'
                                    : 'bg-primary'
                                : 'bg-muted',
                        )}
                    />
                ))}
            </div>

            {full && (
                <p className="flex items-start gap-1.5 text-body-sm text-on-warning-container">
                    <AlertTriangle
                        className="mt-0.5 size-3.5 shrink-0"
                        aria-hidden
                    />
                    Perusahaan ini sudah terisi penuh. Penerimaan tetap bisa
                    dilanjutkan Kaprog dengan alasan.
                </p>
            )}
        </div>
    );
}
