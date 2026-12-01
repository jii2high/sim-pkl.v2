import { Link } from '@inertiajs/react';
import { UserRound } from 'lucide-react';
import { useState } from 'react';
import { ApplicationTimeline } from '@/components/applications/application-timeline';
import { QuotaIndicator } from '@/components/applications/quota-indicator';
import { RejectDialog } from '@/components/applications/reject-dialog';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { reject as rejectVerify } from '@/routes/applications/verify';
import type {
    ApplicationDetail,
    VerificationCard as CardData,
} from '@/types/application';
import type { Paginated } from '@/types/content';
import { VerificationCard } from './verification-card';

/**
 * Verifikasi tab (DESIGN -> Kaprog). The list is server-paginated; the detail
 * panel follows `?application=` so a refresh keeps the selection.
 */
export function VerificationTab({
    applications,
    selected,
    pendingCount,
}: {
    applications: Paginated<CardData>;
    selected: ApplicationDetail | null;
    pendingCount: number;
}) {
    const [rejectTarget, setRejectTarget] = useState<CardData | null>(null);

    return (
        <div className="space-y-4">
            <p className="text-body-sm text-muted-foreground">
                {pendingCount > 0
                    ? `${pendingCount} pengajuan menunggu verifikasimu.`
                    : 'Tidak ada pengajuan yang menunggu verifikasi.'}
            </p>

            <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                <div className="space-y-3">
                    {applications.data.length === 0 ? (
                        <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                            Belum ada pengajuan pada jurusanmu.
                        </p>
                    ) : (
                        applications.data.map((application) => (
                            <VerificationCard
                                key={application.id}
                                application={application}
                                active={selected?.id === application.id}
                                onReject={setRejectTarget}
                            />
                        ))
                    )}

                    {applications.meta.last_page > 1 && (
                        <nav
                            aria-label="Halaman verifikasi"
                            className="flex flex-wrap items-center justify-center gap-1"
                        >
                            {applications.meta.links.map((link) =>
                                link.url === null ? (
                                    <span
                                        key={link.label}
                                        className="min-h-touch px-3 py-2 text-body-sm text-muted-foreground"
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                ) : (
                                    <Button
                                        key={link.label}
                                        asChild
                                        variant={
                                            link.active ? 'default' : 'outline'
                                        }
                                        size="sm"
                                    >
                                        <Link
                                            href={link.url}
                                            preserveScroll
                                            dangerouslySetInnerHTML={{
                                                __html: link.label,
                                            }}
                                        />
                                    </Button>
                                ),
                            )}
                        </nav>
                    )}
                </div>

                <Card className="h-fit gap-3 py-4">
                    <CardHeader className="px-4">
                        <CardTitle className="text-base">
                            {selected ? 'Detail pengajuan' : 'Pilih pengajuan'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4 px-4">
                        {selected === null ? (
                            <p className="text-body-sm text-muted-foreground">
                                Pilih salah satu kartu untuk melihat riwayat dan
                                memutuskan verifikasi.
                            </p>
                        ) : (
                            <>
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <p className="flex items-center gap-2 font-medium">
                                            <UserRound
                                                className="size-4 text-muted-foreground"
                                                aria-hidden
                                            />
                                            {selected.student.name}
                                        </p>
                                        <StatusBadge status={selected.status} />
                                    </div>
                                    <p className="text-body-sm text-muted-foreground">
                                        {selected.student.nis} ·{' '}
                                        {selected.classroom.name} ·{' '}
                                        {selected.major.name}
                                    </p>
                                    <p className="text-body-sm">
                                        {selected.company.name} ·{' '}
                                        {selected.company.address ??
                                            'Alamat belum diisi'}
                                    </p>
                                    <QuotaIndicator
                                        filled={selected.quota.filled}
                                        quota={selected.quota.quota}
                                    />
                                </div>

                                <div className="space-y-1">
                                    <p className="text-label-lg">Riwayat</p>
                                    <ApplicationTimeline
                                        histories={selected.histories}
                                    />
                                </div>
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>

            <RejectDialog
                open={rejectTarget !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setRejectTarget(null);
                    }
                }}
                url={rejectVerify.url(rejectTarget?.id ?? 0)}
                title={
                    rejectTarget
                        ? `Tolak ${rejectTarget.student.name}`
                        : 'Tolak pengajuan'
                }
                description="Catatan wajib minimal 10 karakter dan akan dibaca siswa."
            />
        </div>
    );
}
