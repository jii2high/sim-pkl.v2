import { Link } from '@inertiajs/react';
import { Building2, CalendarClock, ChevronRight } from 'lucide-react';
import { StatusBadge } from '@/components/status-badge';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { relativeTime } from '@/lib/datetime';
import { show } from '@/routes/applications';
import type { ApplicationListItem } from '@/types/application';

/**
 * One application card in the student list (DESIGN -> Tabel ke kartu). The
 * status badge carries its own label and icon, never colour alone.
 */
export function ApplicationCard({
    application,
}: {
    application: ApplicationListItem;
}) {
    return (
        <Card className="gap-4 py-4">
            <CardHeader className="gap-1 px-4">
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <CardTitle className="flex items-start gap-2 text-base">
                        <Building2
                            className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                            aria-hidden
                        />
                        {application.company.name}
                    </CardTitle>
                    <StatusBadge status={application.status} />
                </div>
                <p className="text-body-sm text-muted-foreground">
                    {application.company.address ?? 'Alamat belum diisi'}
                </p>
            </CardHeader>

            <CardContent className="space-y-1 px-4 text-body-sm">
                <p>
                    {application.major.name} · {application.classroom.name}
                </p>
                <p className="flex items-center gap-1.5 text-muted-foreground">
                    <CalendarClock className="size-3.5" aria-hidden />
                    {application.submitted_at
                        ? `Dikirim ${relativeTime(application.submitted_at)}`
                        : 'Belum dikirim'}
                </p>
                {application.last_rejection_note && (
                    <p className="rounded-md bg-error-container p-2 text-on-error-container">
                        Catatan penolakan: {application.last_rejection_note}
                    </p>
                )}
            </CardContent>

            <CardFooter className="px-4">
                <Link
                    href={show.url(application.id)}
                    className="inline-flex min-h-touch items-center gap-1 text-body-sm font-medium text-primary hover:underline"
                >
                    Lihat detail
                    <ChevronRight className="size-4" aria-hidden />
                </Link>
            </CardFooter>
        </Card>
    );
}
