import { Head, Link } from '@inertiajs/react';
import { Clock3, GraduationCap, MessageSquare } from 'lucide-react';
import Heading from '@/components/heading';
import { StatusBadge } from '@/components/status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { copy } from '@/copy';
import { show } from '@/routes/guidance';
import type { GuidanceStudentRow } from '@/types/supervision';

export default function GuruGuidanceIndex({
    students,
}: {
    students: GuidanceStudentRow[];
}) {
    return (
        <>
            <Head title={copy.bimbingan.title} />

            <div className="space-y-6">
                <Heading
                    title={copy.bimbingan.title}
                    description={`${copy.bimbingan.description} Pantau siswa bimbinganmu.`}
                />

                {students.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Belum ada siswa bimbingan pada status sedang PKL.
                    </p>
                ) : (
                    <div className="grid gap-3 lg:grid-cols-2">
                        {students.map((student) => (
                            <Card
                                key={student.application_id}
                                className="gap-3 py-4"
                            >
                                <CardContent className="space-y-2 px-4">
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <p className="flex items-center gap-2 font-medium">
                                            <GraduationCap
                                                className="size-4 text-muted-foreground"
                                                aria-hidden
                                            />
                                            {student.student.name}
                                        </p>
                                        {student.awaiting_feedback ? (
                                            <Badge
                                                variant="outline"
                                                className="gap-1 rounded-full border-transparent bg-warning-container text-label-sm text-on-warning-container"
                                            >
                                                <Clock3
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                                Menunggu tanggapan
                                            </Badge>
                                        ) : (
                                            <StatusBadge
                                                status="sedang_pkl"
                                                label="Aktif"
                                            />
                                        )}
                                    </div>
                                    <p className="text-body-sm text-muted-foreground">
                                        {student.student.nis} ·{' '}
                                        {student.classroom} · {student.major}
                                    </p>
                                    <p className="text-body-sm">
                                        {student.company}
                                    </p>
                                    <p className="flex items-center gap-2 text-body-sm text-muted-foreground">
                                        <MessageSquare
                                            className="size-3.5"
                                            aria-hidden
                                        />
                                        {student.replied_count}/
                                        {student.required} interaksi berbalas
                                    </p>
                                    <Button asChild size="sm" variant="outline">
                                        <Link
                                            href={show.url(
                                                student.application_id,
                                            )}
                                        >
                                            Buka bimbingan
                                        </Link>
                                    </Button>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

GuruGuidanceIndex.layout = {
    breadcrumbs: [{ title: copy.nav.bimbingan, href: '/bimbingan' }],
};
