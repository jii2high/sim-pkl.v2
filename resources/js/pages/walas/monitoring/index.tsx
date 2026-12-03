import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { copy } from '@/copy';
import type { MonitoringStudent } from '@/types/dashboard';

const STAGES: { key: string; label: string }[] = [
    { key: 'draft_verifikasi', label: 'Draft & Verifikasi' },
    { key: 'menunggu_ttd_walas', label: 'Menunggu TTD Walas' },
    { key: 'surat_balasan', label: 'Surat & Balasan' },
    { key: 'sedang_pkl', label: 'Sedang PKL' },
    { key: 'selesai', label: 'Selesai' },
    { key: 'tidak_berlanjut', label: 'Tidak berlanjut' },
];

/**
 * DESIGN -> Walas, Monitoring (M8.3): read-only list of the homeroom's students
 * with a stage chip filter and a search box; rows open the read-only detail.
 */
export default function WalasMonitoringIndex({
    stage,
    q,
    counts,
    students,
}: {
    stage: string | null;
    q: string;
    counts: Record<string, number>;
    students: MonitoringStudent[];
}) {
    const [term, setTerm] = useState(q);

    const visit = (params: { stage?: string | null; q?: string }): void => {
        router.get(
            '/monitoring',
            {
                stage: params.stage ?? stage ?? undefined,
                q: params.q ?? undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <>
            <Head title={copy.nav.monitoring} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.monitoring}
                    description="Daftar siswa kelasmu, baca saja, dengan filter tahap dan pencarian."
                />

                <div className="flex flex-wrap gap-2">
                    <Button
                        variant={stage === null ? 'default' : 'outline'}
                        size="sm"
                        onClick={() => visit({ stage: null })}
                    >
                        Semua
                    </Button>
                    {STAGES.map((item) => (
                        <Button
                            key={item.key}
                            variant={stage === item.key ? 'default' : 'outline'}
                            size="sm"
                            onClick={() => visit({ stage: item.key })}
                        >
                            {item.label} ({counts[item.key] ?? 0})
                        </Button>
                    ))}
                </div>

                <form
                    className="flex flex-wrap gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        visit({ q: term.trim() });
                    }}
                >
                    <label htmlFor="monitoring-search" className="sr-only">
                        Cari siswa
                    </label>
                    <Input
                        id="monitoring-search"
                        value={term}
                        onChange={(event) => setTerm(event.target.value)}
                        placeholder="Cari nama atau NIS (minimal 2 karakter)"
                        className="max-w-sm"
                    />
                    <Button type="submit" variant="outline">
                        <Search className="size-4" aria-hidden />
                        Cari
                    </Button>
                </form>

                {students.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Tidak ada siswa pada filter ini
                        {q !== '' ? ` untuk pencarian “${q}”` : ''}.
                    </p>
                ) : (
                    <Card className="gap-0 overflow-x-auto py-0">
                        <table className="w-full text-body-sm">
                            <thead className="border-b text-left text-muted-foreground">
                                <tr>
                                    <th className="p-3">Nama</th>
                                    <th className="p-3">Kelas</th>
                                    <th className="p-3">Jurusan</th>
                                    <th className="p-3">Perusahaan</th>
                                    <th className="p-3">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {students.map((student) => (
                                    <tr key={student.id}>
                                        <td className="p-3">
                                            <Link
                                                href={`/detail-siswa/${student.student_id}`}
                                                className="font-medium text-primary underline"
                                            >
                                                {student.name}
                                            </Link>
                                            <span className="block text-muted-foreground">
                                                {student.nis}
                                            </span>
                                        </td>
                                        <td className="p-3">
                                            {student.classroom}
                                        </td>
                                        <td className="p-3">{student.major}</td>
                                        <td className="p-3">
                                            {student.company}
                                        </td>
                                        <td className="p-3">
                                            <StatusBadge
                                                status={student.status}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Card>
                )}
            </div>
        </>
    );
}

WalasMonitoringIndex.layout = {
    breadcrumbs: [{ title: copy.nav.monitoring, href: '/monitoring' }],
};
