import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { copy } from '@/copy';
import { show } from '@/routes/external/examiner';
import type { ExaminerListItem } from '@/types/defense';

export default function PortalExaminerIndex({
    person,
    items,
}: {
    person: string | null;
    items: ExaminerListItem[];
}) {
    return (
        <>
            <Head title={copy.defense.examinerPortal.title} />

            <div className="space-y-4">
                <Heading
                    title={copy.defense.examinerPortal.title}
                    description={copy.defense.examinerPortal.description}
                />

                {person !== null && (
                    <p className="text-body-sm text-muted-foreground">
                        {person}
                    </p>
                )}

                {items.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-body-sm text-muted-foreground">
                        {copy.defense.examinerPortal.empty}
                    </p>
                ) : (
                    items.map((item) => (
                        <Card key={item.id}>
                            <CardHeader className="gap-1">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <CardTitle className="text-base">
                                            {item.student}
                                        </CardTitle>
                                        <p className="text-body-sm text-muted-foreground">
                                            {item.company} ·{' '}
                                            {new Date(
                                                item.scheduled_date,
                                            ).toLocaleDateString('id-ID')}{' '}
                                            {item.starts_at} · {item.room}
                                        </p>
                                    </div>
                                    <Badge
                                        variant={
                                            item.scored
                                                ? 'secondary'
                                                : 'default'
                                        }
                                    >
                                        {item.scored
                                            ? copy.defense.examinerPortal.scored
                                            : copy.defense.examinerPortal
                                                  .pending}
                                    </Badge>
                                </div>
                            </CardHeader>
                            <CardContent>
                                <Button asChild>
                                    <Link
                                        href={show.url({ schedule: item.id })}
                                    >
                                        {copy.defense.examinerPortal.open}
                                    </Link>
                                </Button>
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>
        </>
    );
}
