import { Link } from '@inertiajs/react';
import { DataList, type DataColumn } from '@/components/data-list';
import { Button } from '@/components/ui/button';
import type { DefenseSessionRow } from '@/types/defense';

function shortDate(value: string): string {
    return new Date(value).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: '2-digit',
    });
}

export function JadwalTab({ sessions }: { sessions: DefenseSessionRow[] }) {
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
    );
}
