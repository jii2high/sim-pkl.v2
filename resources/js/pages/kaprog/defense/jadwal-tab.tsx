import { CalendarClock, FileText, Printer, UserX } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { copy } from '@/copy';
import { attendance, minutes } from '@/routes/defense';
import type { DefenseScheduleRow, ExaminerOption } from '@/types/defense';
import { DefenseFormDialog } from './defense-form';

function formatDate(value: string): string {
    return new Date(value).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function statusLabel(status: DefenseScheduleRow['status']): string {
    return {
        scheduled: 'Terjadwal',
        completed: 'Selesai',
        absent: 'Tidak hadir',
        cancelled: 'Dibatalkan',
    }[status];
}

function ScheduleRow({ schedule }: { schedule: DefenseScheduleRow }) {
    return (
        <div className="flex flex-wrap items-start justify-between gap-3 border-b py-3 last:border-b-0">
            <div className="space-y-1">
                <p className="flex flex-wrap items-center gap-2 text-label-md">
                    <span className="font-mono">
                        {schedule.starts_at}–{schedule.ends_at}
                    </span>
                    {schedule.student}
                </p>
                <p className="text-body-sm text-muted-foreground">
                    {schedule.room} · {schedule.examiner} · percobaan{' '}
                    {schedule.attempt_no}
                </p>
                <div className="flex flex-wrap gap-2">
                    <Badge variant="secondary">
                        {statusLabel(schedule.status)}
                    </Badge>
                    {schedule.has_conflict && (
                        <Badge variant="destructive">
                            {copy.defense.conflict}
                        </Badge>
                    )}
                </div>
            </div>
            <div className="flex flex-wrap gap-2">
                <Button asChild variant="outline" size="sm">
                    <a
                        href={attendance.url(schedule.id)}
                        target="_blank"
                        rel="noreferrer"
                    >
                        <Printer aria-hidden /> {copy.defense.printAttendance}
                    </a>
                </Button>
                <Button asChild variant="outline" size="sm">
                    <a
                        href={minutes.url(schedule.id)}
                        target="_blank"
                        rel="noreferrer"
                    >
                        <FileText aria-hidden /> {copy.defense.printMinutes}
                    </a>
                </Button>
            </div>
        </div>
    );
}

export function JadwalTab({
    schedules,
    examiners,
}: {
    schedules: DefenseScheduleRow[];
    examiners: ExaminerOption[];
}) {
    if (schedules.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-body-sm text-muted-foreground">
                {copy.defense.noSchedules}
            </p>
        );
    }

    const groups = schedules.reduce<Record<string, DefenseScheduleRow[]>>(
        (accumulator, schedule) => {
            (accumulator[schedule.scheduled_date] ??= []).push(schedule);

            return accumulator;
        },
        {},
    );

    return (
        <div className="grid gap-4">
            {Object.entries(groups).map(([date, rows]) => (
                <Card key={date}>
                    <CardHeader>
                        <CardTitle className="text-base">
                            {formatDate(date)}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {rows.map((schedule) => (
                            <div key={schedule.id}>
                                <ScheduleRow schedule={schedule} />
                                <div className="flex flex-wrap gap-2 pb-3">
                                    {schedule.status === 'scheduled' && (
                                        <>
                                            <DefenseFormDialog
                                                schedule={schedule}
                                                examiners={examiners}
                                                trigger={
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                    >
                                                        <CalendarClock
                                                            aria-hidden
                                                        />{' '}
                                                        {copy.defense.shift}
                                                    </Button>
                                                }
                                            />
                                            <DefenseFormDialog
                                                schedule={schedule}
                                                examiners={examiners}
                                                action="absent"
                                                trigger={
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                    >
                                                        <UserX aria-hidden />{' '}
                                                        {copy.defense.absent}
                                                    </Button>
                                                }
                                            />
                                        </>
                                    )}
                                    {schedule.status === 'completed' && (
                                        <DefenseFormDialog
                                            schedule={schedule}
                                            examiners={examiners}
                                            action="retake"
                                            trigger={
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                >
                                                    {copy.defense.retake}
                                                </Button>
                                            }
                                        />
                                    )}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}
