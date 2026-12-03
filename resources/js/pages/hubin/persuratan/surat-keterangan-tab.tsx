import { router } from '@inertiajs/react';
import { AlertTriangle, Award, FileText, GraduationCap } from 'lucide-react';
import { useState } from 'react';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { formatDate } from '@/lib/datetime';
import type {
    CertificableStudent,
    CompletionLetter,
    PrincipalScan,
} from '@/types/letter';
import { ReissueCompletionDialog } from './reissue-completion-dialog';

/**
 * Tab Surat Keterangan (M8.1, DESIGN -> Hubin, Persuratan). Lists students
 * whose released grade makes them eligible, and the certificates already
 * issued. Publishing is blocked with a banner while the scan or the number
 * format is missing.
 */
export function SuratKeteranganTab({
    students,
    letters,
    principalScan,
    formatReady,
}: {
    students: CertificableStudent[];
    letters: CompletionLetter[];
    principalScan: PrincipalScan | null;
    formatReady: boolean;
}) {
    const [reissueTarget, setReissueTarget] = useState<CompletionLetter | null>(
        null,
    );

    const blocked = principalScan === null || !formatReady;

    const issue = (id: number): void => {
        router.post(
            `/persuratan/surat-keterangan/${id}`,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <div className="space-y-8">
            {principalScan === null && (
                <Banner
                    title="Scan tanda tangan Kepala Sekolah belum diunggah."
                    body="Penerbitan surat keterangan ditolak sampai scan TTD diunggah di Pengaturan."
                />
            )}

            {!formatReady && (
                <Banner
                    title="Format nomor surat keterangan belum diisi."
                    body="Penerbitan surat keterangan ditolak sampai format nomor asli sekolah diisi di Pengaturan."
                />
            )}

            <section className="space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h3 className="flex items-center gap-2 text-headline-sm">
                        <GraduationCap
                            className="size-5 text-muted-foreground"
                            aria-hidden
                        />
                        Siswa memenuhi syarat
                    </h3>
                    <p className="text-body-sm text-muted-foreground">
                        {students.length} siswa siap menerima surat keterangan
                    </p>
                </div>

                {students.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Belum ada siswa dengan nilai akhir dirilis yang belum
                        memiliki surat keterangan.
                    </p>
                ) : (
                    <Card className="gap-0 py-0">
                        <ul className="divide-y">
                            {students.map((student) => (
                                <li
                                    key={student.id}
                                    className="flex flex-wrap items-center justify-between gap-3 p-4"
                                >
                                    <div className="space-y-1">
                                        <p className="font-medium">
                                            {student.student}{' '}
                                            <span className="text-muted-foreground">
                                                · {student.nis}
                                            </span>
                                        </p>
                                        <p className="text-body-sm text-muted-foreground">
                                            {student.classroom} ·{' '}
                                            {student.major} · {student.company}
                                        </p>
                                        <p className="text-body-sm">
                                            Nilai akhir{' '}
                                            <span className="font-medium">
                                                {student.final_score}
                                            </span>
                                            {student.is_pass !== null && (
                                                <span className="text-muted-foreground">
                                                    {' '}
                                                    ·{' '}
                                                    {student.is_pass
                                                        ? 'Lulus'
                                                        : 'Tidak lulus'}
                                                </span>
                                            )}
                                        </p>
                                    </div>

                                    <Button
                                        size="sm"
                                        disabled={blocked}
                                        onClick={() => issue(student.id)}
                                    >
                                        Terbitkan
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    </Card>
                )}
            </section>

            <section className="space-y-3">
                <h3 className="flex items-center gap-2 text-headline-sm">
                    <Award
                        className="size-5 text-muted-foreground"
                        aria-hidden
                    />
                    Surat keterangan terbit
                </h3>

                {letters.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Belum ada surat keterangan yang diterbitkan.
                    </p>
                ) : (
                    <Card className="gap-0 py-0">
                        <ul className="divide-y">
                            {letters.map((letter) => (
                                <li
                                    key={letter.id}
                                    className="flex flex-wrap items-center justify-between gap-3 p-4"
                                >
                                    <div className="space-y-1">
                                        <p className="font-medium break-words">
                                            {letter.number}
                                        </p>
                                        <p className="text-body-sm text-muted-foreground">
                                            {letter.student ?? 'Siswa'} ·{' '}
                                            {letter.company ?? 'Perusahaan'} ·{' '}
                                            {formatDate(letter.issued_at)}
                                        </p>
                                        {letter.final_score && (
                                            <p className="text-body-sm text-muted-foreground">
                                                Nilai akhir {letter.final_score}
                                                {letter.is_pass !== null &&
                                                    ` · ${
                                                        letter.is_pass
                                                            ? 'Lulus'
                                                            : 'Tidak lulus'
                                                    }`}
                                            </p>
                                        )}
                                        {letter.replaced_by && (
                                            <p className="text-body-sm text-muted-foreground">
                                                Digantikan oleh{' '}
                                                {letter.replaced_by}
                                            </p>
                                        )}
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2">
                                        <StatusBadge status={letter.status} />
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                        >
                                            <a href={letter.download_url}>
                                                <FileText
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Unduh
                                            </a>
                                        </Button>
                                        {letter.status === 'berlaku' && (
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    setReissueTarget(letter)
                                                }
                                            >
                                                Terbitkan ulang
                                            </Button>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </Card>
                )}
            </section>

            {reissueTarget !== null && (
                <ReissueCompletionDialog
                    letter={reissueTarget}
                    onClose={() => setReissueTarget(null)}
                />
            )}
        </div>
    );
}

function Banner({ title, body }: { title: string; body: string }) {
    return (
        <div className="flex flex-wrap items-start gap-3 rounded-lg bg-warning-container p-4 text-on-warning-container">
            <AlertTriangle className="mt-0.5 size-5 shrink-0" aria-hidden />
            <div className="space-y-2 text-body-sm">
                <p className="font-medium">{title}</p>
                <p>{body}</p>
                <Button asChild variant="outline" size="sm">
                    <a href="/pengaturan">Buka Pengaturan</a>
                </Button>
            </div>
        </div>
    );
}
