import { Link } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';
import { Card } from '@/components/ui/card';
import type { StuckRow } from '@/types/dashboard';

/**
 * DESIGN -> daftar macet: applications and reports that have not moved within
 * the configured business-day window (M3).
 */
export function StuckList({
    rows,
    emptyLabel = 'Tidak ada pengajuan atau laporan yang macet.',
}: {
    rows: StuckRow[];
    emptyLabel?: string;
}) {
    if (rows.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                {emptyLabel}
            </p>
        );
    }

    return (
        <Card className="gap-0 py-0">
            <ul className="divide-y">
                {rows.map((row) => (
                    <li key={`${row.kind}-${row.id}`}>
                        <Link
                            href={row.href}
                            className="flex items-center justify-between gap-3 p-4"
                        >
                            <div className="space-y-0.5">
                                <p className="font-medium">{row.student}</p>
                                <p className="text-body-sm text-muted-foreground">
                                    {row.company} ·{' '}
                                    {row.kind === 'report'
                                        ? 'Laporan'
                                        : 'Pengajuan'}
                                </p>
                            </div>
                            <span className="flex items-center gap-1 text-body-sm text-warning">
                                <AlertTriangle className="size-4" aria-hidden />
                                {row.business_days} hari kerja
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </Card>
    );
}
