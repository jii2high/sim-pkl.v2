import { Head, router } from '@inertiajs/react';
import { Building2, UserRound } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { BulkResultItem } from '@/components/bulk-result';
import Heading from '@/components/heading';
import { QuotaIndicator } from '@/components/applications/quota-indicator';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { copy } from '@/copy';
import { relativeTime } from '@/lib/datetime';
import { approve, reject as rejectRoute } from '@/routes/gate-ttd';
import type { GateCounts, VerificationCard } from '@/types/application';
import { BulkApproveBar } from './bulk-approve-bar';
import { RejectDialog } from './reject-dialog';

/**
 * Gate 2 (DESIGN -> Wali Kelas, Gate TTD): a class-scoped checklist. Approving
 * signs the application and hands it to the letter queue; rejecting needs a
 * note of at least 10 characters (BR-04).
 */
export default function WalasGateIndex({
    items,
    counts,
}: {
    items: VerificationCard[];
    counts: GateCounts;
}) {
    const [selected, setSelected] = useState<number[]>([]);
    const [rejectTarget, setRejectTarget] = useState<VerificationCard | null>(
        null,
    );
    const [results, setResults] = useState<BulkResultItem[] | null>(null);

    useEffect(() => {
        return router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const rows = flash?.gateResults as BulkResultItem[] | undefined;

            if (Array.isArray(rows)) {
                setResults(rows);
            }
        });
    }, []);

    const toggle = (id: number): void => {
        setSelected((current) =>
            current.includes(id)
                ? current.filter((value) => value !== id)
                : [...current, id],
        );
    };

    const approveOne = (application: VerificationCard): void => {
        router.patch(approve.url(application.id), {}, { preserveScroll: true });
    };

    return (
        <>
            <Head title={copy.nav.gateTtd} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.gateTtd}
                    description="Tanda tangani pengajuan siswa kelasmu yang sudah lolos verifikasi Kaprog."
                />

                <p className="text-body-sm text-muted-foreground">
                    {counts.waiting} menunggu tanda tangan · {counts.approved}{' '}
                    sudah ditandatangani dan menunggu surat.
                </p>

                {items.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Tidak ada pengajuan yang menunggu tanda tanganmu.
                    </p>
                ) : (
                    <div className="space-y-3">
                        {items.map((item) => (
                            <Card key={item.id} className="gap-3 py-4">
                                <CardHeader className="gap-1 px-4">
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <CardTitle className="flex items-start gap-2 text-base">
                                            <Checkbox
                                                checked={selected.includes(
                                                    item.id,
                                                )}
                                                onCheckedChange={() =>
                                                    toggle(item.id)
                                                }
                                                aria-label={`Pilih ${item.student.name}`}
                                            />
                                            <UserRound
                                                className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                                aria-hidden
                                            />
                                            {item.student.name}
                                        </CardTitle>
                                        <StatusBadge status={item.status} />
                                    </div>
                                    <p className="text-body-sm text-muted-foreground">
                                        {item.student.nis} ·{' '}
                                        {item.classroom.name} ·{' '}
                                        {item.major.name} · dikirim{' '}
                                        {relativeTime(item.submitted_at)}
                                    </p>
                                </CardHeader>

                                <CardContent className="space-y-3 px-4">
                                    <p className="flex items-start gap-2 text-body-sm">
                                        <Building2
                                            className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                            aria-hidden
                                        />
                                        <span>
                                            {item.company.name}
                                            <span className="block text-muted-foreground">
                                                {item.company.address ??
                                                    'Alamat belum diisi'}
                                            </span>
                                        </span>
                                    </p>

                                    <QuotaIndicator
                                        filled={item.quota.filled}
                                        quota={item.quota.quota}
                                    />

                                    {item.last_rejection_note && (
                                        <p className="rounded-md bg-error-container p-2 text-body-sm text-on-error-container">
                                            Catatan terakhir:{' '}
                                            {item.last_rejection_note}
                                        </p>
                                    )}

                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            className="min-h-touch"
                                            onClick={() => approveOne(item)}
                                        >
                                            Setujui
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            className="min-h-touch"
                                            onClick={() =>
                                                setRejectTarget(item)
                                            }
                                        >
                                            Tolak
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}

                <BulkApproveBar
                    selected={selected}
                    onClear={() => setSelected([])}
                    results={results}
                    onResults={setResults}
                />

                <RejectDialog
                    open={rejectTarget !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setRejectTarget(null);
                        }
                    }}
                    url={rejectRoute.url(rejectTarget?.id ?? 0)}
                    title={
                        rejectTarget
                            ? `Tolak ${rejectTarget.student.name}`
                            : 'Tolak pengajuan'
                    }
                />
            </div>
        </>
    );
}

WalasGateIndex.layout = {
    breadcrumbs: [{ title: copy.nav.gateTtd, href: '/gate-ttd' }],
};
