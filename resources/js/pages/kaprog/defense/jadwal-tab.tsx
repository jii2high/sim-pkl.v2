import { Link } from '@inertiajs/react';
import { DataList, type DataColumn } from '@/components/data-list';
import { Button } from '@/components/ui/button';
import { copy } from '@/copy';
import type {
    DefensePoolRow,
    DefenseSessionRow,
    ExaminerOption,
} from '@/types/defense';
import { DefenseSessionDialog } from './defense-session-dialog';

function shortDate(value: string): string {
    return new Date(value).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: '2-digit',
    });
}

export function JadwalTab({
    sessions,
    pool,
    examiners,
}: {
    sessions: DefenseSessionRow[];
    pool: DefensePoolRow[];
    examiners: ExaminerOption[];
}) {
    const columns: DataColumn<DefenseSessionRow>[] = [
        {
            key: 'session',
            label: 'Hari / Sesi',
            render: (row) => (
                <div className="space-y-0.5">
                    <p className="font-medium">
                        Hari {row.day_no} · Sesi {row.session_no}
                    </p>
                    <p className="data-tabular text-label-sm text-muted-foreground">
                        {row.starts_at}–{row.ends_at}
                    </p>
                    {row.has_conflict && (
                        <p className="text-label-sm text-warning">
                            {copy.defense.conflict}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'date',
            label: 'Tanggal',
            render: (row) => (
                <span className="data-tabular">{shortDate(row.date)}</span>
            ),
        },
        {
            key: 'count',
            label: 'Jumlah siswa',
            render: (row) => `${row.student_count} siswa`,
        },
        {
            key: 'examiner',
            label: 'Penguji',
            render: (row) => (
                <div className="space-y-0.5">
                    <p>{row.examiner}</p>
                    <p className="text-label-sm text-muted-foreground">
                        {row.room}
                    </p>
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-body-sm text-muted-foreground">
                    Satu sesi berisi beberapa siswa pada tanggal, jam, ruang,
                    dan penguji yang sama.
                </p>
                <DefenseSessionDialog examiners={examiners} students={pool} />
            </div>

            <DataList
                items={sessions}
                columns={columns}
                actions={(row) => (
                    <Button asChild variant="outline" size="sm">
                        <Link href={`/sidang/sesi/${row.id}`}>Detail</Link>
                    </Button>
                )}
                empty="Belum ada jadwal sidang."
            />
        </div>
    );
}
