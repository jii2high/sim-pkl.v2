import { AlertTriangle } from 'lucide-react';
import { Card } from '@/components/ui/card';
import type { ReportMonitoringRow } from '@/types/report';

/**
 * DESIGN -> Kaprog, Laporan tab Monitoring (M8.3): each report's current
 * approval step with a "macet" marker from the shared detector.
 */
export function MonitoringTab({ rows }: { rows: ReportMonitoringRow[] }) {
    if (rows.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                Belum ada laporan pada jurusanmu.
            </p>
        );
    }

    return (
        <Card className="gap-0 overflow-x-auto py-0">
            <table className="w-full text-body-sm">
                <thead className="border-b text-left text-muted-foreground">
                    <tr>
                        <th className="p-3">Siswa</th>
                        <th className="p-3">Perusahaan</th>
                        <th className="p-3">Versi</th>
                        <th className="p-3">Langkah</th>
                        <th className="p-3">Status</th>
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {rows.map((row) => (
                        <tr key={row.id}>
                            <td className="p-3 font-medium">{row.student}</td>
                            <td className="p-3">{row.company}</td>
                            <td className="p-3">v{row.version_no}</td>
                            <td className="p-3">{row.current_step ?? '-'}</td>
                            <td className="p-3">
                                <span className="inline-flex items-center gap-2">
                                    {row.status}
                                    {row.stuck && (
                                        <span className="inline-flex items-center gap-1 text-warning">
                                            <AlertTriangle
                                                className="size-3.5"
                                                aria-hidden
                                            />
                                            Macet
                                        </span>
                                    )}
                                </span>
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </Card>
    );
}
