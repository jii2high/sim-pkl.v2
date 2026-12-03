import { Head } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { copy } from '@/copy';
import type { StudentDefense } from '@/types/defense';

function CheckItem({ label, ok }: { label: string; ok: boolean }) {
    return (
        <span className="inline-flex items-center gap-1 text-body-sm">
            {ok ? (
                <Check className="size-4 text-primary" aria-hidden />
            ) : (
                <X className="size-4 text-muted-foreground" aria-hidden />
            )}
            {label}
        </span>
    );
}

function statusLabel(status: string): string {
    return (
        {
            scheduled: 'Terjadwal',
            completed: 'Selesai',
            absent: 'Tidak hadir',
            cancelled: 'Dibatalkan',
        }[status] ?? status
    );
}

export default function StudentDefenseIndex({
    schedule,
    readiness,
}: StudentDefense) {
    return (
        <>
            <Head title={copy.defense.studentPage.title} />

            <div className="space-y-6">
                <Heading
                    title={copy.defense.studentPage.title}
                    description={copy.defense.studentPage.description}
                />

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            {copy.defense.studentPage.schedule}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {schedule === null ? (
                            <p className="text-body-sm text-muted-foreground">
                                {copy.defense.studentPage.empty}
                            </p>
                        ) : (
                            <>
                                <p className="text-body-md">
                                    {new Date(
                                        schedule.scheduled_date,
                                    ).toLocaleDateString('id-ID', {
                                        weekday: 'long',
                                        day: 'numeric',
                                        month: 'long',
                                        year: 'numeric',
                                    })}{' '}
                                    · {schedule.starts_at}–{schedule.ends_at}
                                </p>
                                <p className="text-body-sm text-muted-foreground">
                                    {schedule.room} · {schedule.examiner}
                                </p>
                                <Badge variant="secondary">
                                    {statusLabel(schedule.status)}
                                </Badge>
                            </>
                        )}
                    </CardContent>
                </Card>

                {readiness !== null && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {copy.defense.studentPage.readiness}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-4">
                            <CheckItem
                                label={copy.defense.reportLegit}
                                ok={readiness.report_legit}
                            />
                            <CheckItem
                                label={copy.defense.schemePublished}
                                ok={readiness.scheme_published}
                            />
                            <CheckItem
                                label={copy.defense.examinerAssigned}
                                ok={readiness.examiner_assigned}
                            />
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}
