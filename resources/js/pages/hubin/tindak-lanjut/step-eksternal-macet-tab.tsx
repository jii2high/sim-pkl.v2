import { router } from '@inertiajs/react';
import { AlertTriangle, Send } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { formatDate } from '@/lib/datetime';
import type { StuckExternalReport } from '@/types/external';

const STEP_LABELS: Record<number, string> = {
    3: 'Pembimbing Industri',
    4: 'Kepala Industri',
};

/**
 * Tab Step Eksternal Macet (M8.2, DESIGN -> Hubin, Tindak Lanjut). BR-22(b):
 * each waiting external step gets a one-click resend; a new link is issued and
 * the old one is revoked.
 */
export function StepEksternalMacetTab({
    reports,
}: {
    reports: StuckExternalReport[];
}) {
    const resend = (id: number): void => {
        router.post(
            `/tindak-lanjut/laporan/${id}/kirim-ulang`,
            {},
            { preserveScroll: true },
        );
    };

    if (reports.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                Tidak ada step eksternal yang macet. Semua penanda tangan
                industri merespons tepat waktu.
            </p>
        );
    }

    return (
        <div className="space-y-8">
            <div className="flex flex-wrap items-start gap-3 rounded-lg bg-warning-container p-4 text-on-warning-container">
                <AlertTriangle className="mt-0.5 size-5 shrink-0" aria-hidden />
                <p className="text-body-sm">
                    {reports.length} laporan menunggu tanda tangan eksternal
                    lebih dari 3 hari kerja. Kirim ulang tautan untuk
                    mengingatkan penanda tangan.
                </p>
            </div>

            <Card className="gap-0 py-0">
                <ul className="divide-y">
                    {reports.map((report) => (
                        <li
                            key={report.id}
                            className="flex flex-wrap items-center justify-between gap-3 p-4"
                        >
                            <div className="space-y-1">
                                <p className="font-medium">{report.student}</p>
                                <p className="text-body-sm text-muted-foreground">
                                    {report.company} · Langkah{' '}
                                    {report.step_no ?? '-'} ·{' '}
                                    {report.step_no !== null
                                        ? (STEP_LABELS[report.step_no] ??
                                          'Penanda tangan')
                                        : 'Penanda tangan'}
                                </p>
                                <p className="text-body-sm text-muted-foreground">
                                    Penanda tangan:{' '}
                                    {report.signer ?? 'belum terverifikasi'} ·{' '}
                                    {report.business_days} hari kerja
                                    {report.last_reminded_at
                                        ? ` · pengingat terakhir ${formatDate(
                                              report.last_reminded_at,
                                          )}`
                                        : ''}
                                </p>
                            </div>

                            <Button size="sm" onClick={() => resend(report.id)}>
                                <Send className="size-4" aria-hidden />
                                Kirim ulang tautan
                            </Button>
                        </li>
                    ))}
                </ul>
            </Card>
        </div>
    );
}
