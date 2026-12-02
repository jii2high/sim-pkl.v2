import { Link } from '@inertiajs/react';
import { Building2, GraduationCap, Paperclip } from 'lucide-react';
import { QuotaIndicator } from '@/components/applications/quota-indicator';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { index } from '@/routes/applications';
import type { AcceptanceCard as CardData } from '@/types/application';

/**
 * One row in the Kaprog Penerimaan list (M5.1). Actions are gated by the
 * server-computed `can` flags; "Terima" stays disabled with the written reason
 * until the company reply exists (M5.1-2).
 */
export function PenerimaanCard({
    application,
    active,
    onAccept,
    onReject,
    onNoReply,
    onWithdraw,
}: {
    application: CardData;
    active: boolean;
    onAccept: (application: CardData) => void;
    onReject: (application: CardData) => void;
    onNoReply: (application: CardData) => void;
    onWithdraw: (application: CardData) => void;
}) {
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

                {application.company_reply.view_url && (
                    <a
                        className="inline-flex items-center gap-2 text-body-sm font-medium text-primary underline"
                        href={application.company_reply.view_url}
                        target="_blank"
                        rel="noreferrer"
                    >
                        <Paperclip className="size-4" aria-hidden />
                        Lihat surat balasan
                    </a>
                )}

                <div className="flex flex-wrap gap-2">
                    <Button
                        asChild
                        variant="outline"
                        size="sm"
                        className="min-h-touch"
                    >
                        <Link
                            href={index.url({
                                query: {
                                    tab: 'penerimaan',
                                    application: application.id,
                                },
                            })}
                        >
                            Lihat detail
                        </Link>
                    </Button>

                    {application.can.withdraw && (
                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            className="min-h-touch"
                            onClick={() => onWithdraw(application)}
                        >
                            Tandai mundur
                        </Button>
                    )}

                    {!application.can.withdraw && (
                        <>
                            <Button
                                type="button"
                                size="sm"
                                className="min-h-touch"
                                onClick={() => onAccept(application)}
                                disabled={!application.can.accept}
                                title={
                                    application.can.accept_reason ?? undefined
                                }
                            >
                                Terima
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                className="min-h-touch"
                                onClick={() => onReject(application)}
                                disabled={!application.can.reject}
                            >
                                Tolak perusahaan
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="min-h-touch"
                                onClick={() => onNoReply(application)}
                                disabled={!application.can.no_reply}
                            >
                                Tidak ada balasan
                            </Button>
                        </>
                    )}
                </div>

                {!application.can.accept &&
                    !application.can.withdraw &&
                    application.can.accept_reason && (
                        <p className="text-body-sm text-muted-foreground">
                            {application.can.accept_reason}
                        </p>
                    )}
            </CardContent>
        </Card>
    );
}
