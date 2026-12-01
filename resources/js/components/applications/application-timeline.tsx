import { StatusBadge } from '@/components/status-badge';
import { relativeTime } from '@/lib/datetime';
import type { ApplicationHistoryItem } from '@/types/application';

const actionLabels: Record<string, string> = {
    submitted: 'Pengajuan dikirim',
    revised: 'Pengajuan diperbaiki',
    cancelled: 'Pengajuan dibatalkan',
    kaprog_approved: 'Disetujui Kaprog',
    kaprog_rejected: 'Ditolak Kaprog',
    walas_approved: 'Disetujui Wali Kelas',
    walas_rejected: 'Ditolak Wali Kelas',
    signer_exception_granted: 'Pengecualian penanda tangan',
};

/**
 * Application history (BR-85). Reused by the Kaprog verification panel, so a
 * rejection note stays readable after the student revises (AC-20).
 */
export function ApplicationTimeline({
    histories,
}: {
    histories: ApplicationHistoryItem[];
}) {
    if (histories.length === 0) {
        return (
            <p className="text-body-sm text-muted-foreground">
                Belum ada riwayat untuk pengajuan ini.
            </p>
        );
    }

    return (
        <ol className="space-y-4">
            {histories.map((history) => (
                <li key={history.id} className="flex gap-3">
                    <span
                        className="mt-1.5 size-2 shrink-0 rounded-full bg-primary"
                        aria-hidden
                    />
                    <div className="space-y-1">
                        <div className="flex flex-wrap items-center gap-2">
                            <p className="text-body-sm font-medium">
                                {actionLabels[history.action] ?? history.action}
                            </p>
                            {history.status_to && (
                                <StatusBadge status={history.status_to} />
                            )}
                        </div>
                        <p className="text-body-sm text-muted-foreground">
                            {history.actor_name ?? 'Sistem'}
                            {' · '}
                            {relativeTime(history.created_at)}
                        </p>
                        {history.note && (
                            <p className="rounded-md bg-muted/50 p-2 text-body-sm whitespace-pre-line">
                                {history.note}
                            </p>
                        )}
                    </div>
                </li>
            ))}
        </ol>
    );
}
