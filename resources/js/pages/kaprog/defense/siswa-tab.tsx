import { useMemo } from 'react';
import { DataList, type DataColumn } from '@/components/data-list';
import { Badge } from '@/components/ui/badge';
import type {
    DefensePoolRow,
    DefenseScheduleRow,
    ExaminerOption,
} from '@/types/defense';
import type { GradeRow } from '@/types/grade';
import { SidangStudentActions, type SidangStudentRow } from './siswa-actions';

function statusLabel(row: SidangStudentRow): string {
    if (row.grade?.released_at) {
        return 'Nilai dirilis';
    }

    if (row.grade?.final_score) {
        return 'Nilai difinalkan';
    }

    if (row.schedule?.status === 'scheduled') {
        return 'Terjadwal';
    }

    if (row.schedule?.status === 'completed') {
        return 'Sidang selesai';
    }

    if (row.schedule?.status === 'absent') {
        return 'Tidak hadir';
    }

    if (row.pool?.can_schedule) {
        return 'Siap dijadwalkan';
    }

    return 'Belum siap';
}

export function SiswaTab({
    nilai,
    pool,
    schedules,
    examiners,
}: {
    nilai: GradeRow[];
    pool: DefensePoolRow[];
    schedules: DefenseScheduleRow[];
    examiners: ExaminerOption[];
}) {
    const rows = useMemo<SidangStudentRow[]>(() => {
        const poolById = new Map(pool.map((row) => [row.application_id, row]));
        const byApplication = new Map<number, DefenseScheduleRow[]>();

        for (const schedule of schedules) {
            const list = byApplication.get(schedule.application_id) ?? [];
            list.push(schedule);
            byApplication.set(schedule.application_id, list);
        }

        return nilai.map((grade): SidangStudentRow => {
            const list = (byApplication.get(grade.application_id) ?? [])
                .slice()
                .sort((a, b) => b.id - a.id);
            const latest = list[0] ?? null;

            return {
                id: grade.application_id,
                applicationId: grade.application_id,
                name: grade.student ?? 'Siswa',
                classroom: grade.classroom,
                grade,
                pool: poolById.get(grade.application_id) ?? null,
                schedule:
                    latest !== null && latest.status !== 'cancelled'
                        ? latest
                        : null,
            };
        });
    }, [nilai, pool, schedules]);

    const columns: DataColumn<SidangStudentRow>[] = [
        {
            key: 'student',
            label: 'Siswa',
            render: (row) => (
                <div className="space-y-0.5">
                    <p className="font-medium">{row.name}</p>
                    <p className="text-label-sm text-muted-foreground">
                        {row.classroom ?? '-'}
                    </p>
                </div>
            ),
        },
        {
            key: 'score',
            label: 'Nilai',
            render: (row) => (
                <span className="data-tabular">
                    {row.grade?.final_score ?? '—'}
                </span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => (
                <div className="space-y-1">
                    <Badge variant="outline">{statusLabel(row)}</Badge>
                    {row.schedule?.has_conflict && (
                        <p className="text-label-sm text-warning">Bentrok</p>
                    )}
                </div>
            ),
        },
    ];

    return (
        <DataList
            items={rows}
            columns={columns}
            actions={(row) => (
                <SidangStudentActions row={row} examiners={examiners} />
            )}
            empty="Belum ada siswa siap sidang."
        />
    );
}
