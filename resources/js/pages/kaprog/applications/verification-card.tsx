import { router } from '@inertiajs/react';
import { Building2, GraduationCap } from 'lucide-react';
import { useState } from 'react';
import { QuotaIndicator } from '@/components/applications/quota-indicator';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { approve } from '@/routes/applications/verify';
import { index } from '@/routes/applications';
import type { VerificationCard as CardData } from '@/types/application';

/**
 * One verification card. Clicking it opens the detail panel through the shared
 * `/pengajuan?application=` URL, so the browser keeps one page.
 */
export function VerificationCard({
    application,
    active,
    onReject,
}: {
    application: CardData;
    active: boolean;
    onReject: (application: CardData) => void;
}) {
    const [processing, setProcessing] = useState(false);

    const approveNow = (): void => {
        router.patch(
            approve.url(application.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <Card className={cn('gap-3 py-4', active && 'ring-2 ring-primary')}>
            <CardHeader className="gap-1 px-4">
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <CardTitle className="flex items-start gap-2 text-base">
                        <GraduationCap
                            className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            aria-hidden
                        />
                        {application.student.name}
                    </CardTitle>
                    <StatusBadge status={application.status} />
                </div>
                <p className="text-body-sm text-muted-foreground">
                    {application.student.nis} · {application.classroom.name} ·{' '}
                    {application.major.name}
                </p>
            </CardHeader>

            <CardContent className="space-y-3 px-4">
                <p className="flex items-start gap-2 text-body-sm">
                    <Building2
                        className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        aria-hidden
                    />
                    <span>
                        {application.company.name}
                        <span className="block text-muted-foreground">
                            {application.company.address ??
                                'Alamat belum diisi'}
                        </span>
                    </span>
                </p>

                <QuotaIndicator
                    filled={application.quota.filled}
                    quota={application.quota.quota}
                />

                {application.last_rejection_note && (
                    <p className="rounded-md bg-error-container p-2 text-body-sm text-on-error-container">
                        Catatan terakhir: {application.last_rejection_note}
                    </p>
                )}

                <div className="flex flex-wrap gap-2">
                    <Button
                        asChild
                        variant="outline"
                        size="sm"
                        className="min-h-touch"
                    >
                        <a
                            href={index.url({
                                query: { application: application.id },
                            })}
                        >
                            Lihat detail
                        </a>
                    </Button>

                    {application.can.approve && (
                        <Button
                            type="button"
                            size="sm"
                            className="min-h-touch"
                            onClick={approveNow}
                            disabled={processing}
                        >
                            {processing && <Spinner />} Setujui
                        </Button>
                    )}

                    {application.can.reject && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            className="min-h-touch"
                            onClick={() => onReject(application)}
                        >
                            Tolak
                        </Button>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}
