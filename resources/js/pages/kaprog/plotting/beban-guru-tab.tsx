import { Building2, Users } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type { WorkloadRow } from '@/types/supervision';

/**
 * Teacher workload per company period (AC-74). The bar caps at 10; an at-cap
 * teacher is flagged so the Kaprog does not attempt an 11th plot.
 */
export function BebanGuruTab({ workload }: { workload: WorkloadRow[] }) {
    if (workload.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                Belum ada penugasan pembimbing untuk ditampilkan.
            </p>
        );
    }

    return (
        <div className="grid gap-4 lg:grid-cols-2">
            {workload.map((row) => (
                <Card key={row.company_period_id} className="gap-3 py-4">
                    <CardHeader className="px-4">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Building2
                                className="size-4 text-muted-foreground"
                                aria-hidden
                            />
                            {row.company.name}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 px-4">
                        {row.teachers.length === 0 ? (
                            <p className="text-body-sm text-muted-foreground">
                                Belum ada guru yang membimbing di perusahaan
                                ini.
                            </p>
                        ) : (
                            row.teachers.map((teacherRow) => (
                                <div
                                    key={teacherRow.teacher.id}
                                    className="space-y-1"
                                >
                                    <div className="flex items-center justify-between gap-2 text-body-sm">
                                        <span className="flex items-center gap-2 font-medium">
                                            <Users
                                                className="size-3.5 text-muted-foreground"
                                                aria-hidden
                                            />
                                            {teacherRow.teacher.name}
                                        </span>
                                        <span
                                            className={cn(
                                                'text-muted-foreground',
                                                teacherRow.at_cap &&
                                                    'font-medium text-warning',
                                            )}
                                        >
                                            {teacherRow.count}/{teacherRow.cap}
                                        </span>
                                    </div>
                                    <div className="flex gap-0.5">
                                        {Array.from(
                                            { length: teacherRow.cap },
                                            (_, index) => (
                                                <span
                                                    key={index}
                                                    className={cn(
                                                        'h-2 flex-1 rounded-full',
                                                        index < teacherRow.count
                                                            ? teacherRow.at_cap
                                                                ? 'bg-warning'
                                                                : 'bg-primary'
                                                            : 'bg-muted',
                                                    )}
                                                />
                                            ),
                                        )}
                                    </div>
                                    {teacherRow.at_cap && (
                                        <p className="text-body-sm text-warning">
                                            Sudah mencapai batas 10 siswa. Plot
                                            siswa lain ke guru berbeda.
                                        </p>
                                    )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}
