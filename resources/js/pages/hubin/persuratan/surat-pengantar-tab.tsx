import { Link } from '@inertiajs/react';
import { AlertTriangle, Building2, FileText, Users } from 'lucide-react';
import { useState } from 'react';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { formatDate } from '@/lib/datetime';
import type { IssuedLetter, LetterGroup, PrincipalScan } from '@/types/letter';
import { CancelLetterDialog } from './cancel-letter-dialog';
import { IssueLetterDialog } from './issue-letter-dialog';

/**
 * Tab Surat Pengantar (DESIGN -> Hubin, Persuratan). Groups waiting for a
 * letter are selected and issued; issued letters can be downloaded or
 * cancelled and replaced with a reason.
 */
export function SuratPengantarTab({
    groups,
    letters,
    principalScan,
    nextNumber,
}: {
    groups: LetterGroup[];
    letters: IssuedLetter[];
    principalScan: PrincipalScan | null;
    nextNumber: number;
}) {
    const [selected, setSelected] = useState<number[]>([]);
    const [issueTarget, setIssueTarget] = useState<number[] | null>(null);
    const [cancelTarget, setCancelTarget] = useState<IssuedLetter | null>(null);

    const toggle = (id: number): void => {
        setSelected((current) =>
            current.includes(id)
                ? current.filter((value) => value !== id)
                : [...current, id],
        );
    };

    return (
        <div className="space-y-8">
            {principalScan === null && (
                <div className="flex flex-wrap items-start gap-3 rounded-lg bg-warning-container p-4 text-on-warning-container">
                    <AlertTriangle
                        className="mt-0.5 size-5 shrink-0"
                        aria-hidden
                    />
                    <div className="space-y-2 text-body-sm">
                        <p className="font-medium">
                            Scan tanda tangan Kepala Sekolah belum diunggah.
                        </p>
                        <p>
                            Penerbitan surat ditolak sampai scan TTD diunggah di
                            Pengaturan.
                        </p>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/pengaturan">Buka Pengaturan</Link>
                        </Button>
                    </div>
                </div>
            )}

            <section className="space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h3 className="flex items-center gap-2 text-headline-sm">
                        <Users
                            className="size-5 text-muted-foreground"
                            aria-hidden
                        />
                        Kelompok siap terbit
                    </h3>
                    <p className="text-body-sm text-muted-foreground">
                        {groups.length} kelompok menunggu surat
                    </p>
                </div>

                {selected.length > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-card p-3">
                        <p className="text-body-sm">
                            {selected.length} kelompok dipilih
                        </p>
                        <div className="flex flex-wrap items-center gap-2">
                            {principalScan === null && (
                                <p className="text-body-sm text-destructive">
                                    Unggah scan TTD Kepala Sekolah dulu.
                                </p>
                            )}
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => setSelected([])}
                            >
                                Batal pilih
                            </Button>
                            <Button
                                onClick={() => setIssueTarget(selected)}
                                disabled={principalScan === null}
                            >
                                {selected.length === 1
                                    ? 'Terbitkan surat'
                                    : `Terbitkan serangkaian (${selected.length})`}
                            </Button>
                        </div>
                    </div>
                )}

                {groups.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Belum ada kelompok yang menunggu surat pengantar.
                    </p>
                ) : (
                    <div className="space-y-3">
                        {groups.map((group) => (
                            <Card
                                key={group.id}
                                className={
                                    selected.includes(group.id)
                                        ? 'gap-3 py-4 ring-2 ring-primary'
                                        : 'gap-3 py-4'
                                }
                            >
                                <CardHeader className="gap-1 px-4">
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <CardTitle className="flex items-start gap-2 text-base">
                                            <Checkbox
                                                checked={selected.includes(
                                                    group.id,
                                                )}
                                                onCheckedChange={() =>
                                                    toggle(group.id)
                                                }
                                                aria-label={`Pilih kelompok ${group.company}`}
                                            />
                                            <Building2
                                                className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                                aria-hidden
                                            />
                                            {group.company}
                                        </CardTitle>
                                        <span className="text-label-sm text-muted-foreground">
                                            {group.members.length}/6 siswa
                                            {group.closed ? ' · penuh' : ''}
                                        </span>
                                    </div>
                                    <p className="text-body-sm text-muted-foreground">
                                        {group.company_address ??
                                            'Alamat perusahaan belum diisi'}
                                    </p>
                                </CardHeader>

                                <CardContent className="px-4">
                                    <ul className="space-y-1 text-body-sm">
                                        {group.members.map((member) => (
                                            <li
                                                key={member.id}
                                                className="flex flex-wrap justify-between gap-2"
                                            >
                                                <span>
                                                    {member.name}{' '}
                                                    <span className="text-muted-foreground">
                                                        · {member.nis}
                                                    </span>
                                                </span>
                                                <span className="text-muted-foreground">
                                                    {member.classroom} ·{' '}
                                                    {member.major}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </section>

            <section className="space-y-3">
                <h3 className="flex items-center gap-2 text-headline-sm">
                    <FileText
                        className="size-5 text-muted-foreground"
                        aria-hidden
                    />
                    Surat pengantar terbit
                </h3>

                {letters.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Belum ada surat pengantar yang diterbitkan.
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
                                            {letter.company ?? 'Perusahaan'} ·{' '}
                                            {formatDate(letter.issued_at)} ·{' '}
                                            {letter.members.length} siswa
                                        </p>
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
                                                Unduh
                                            </a>
                                        </Button>
                                        {letter.status === 'berlaku' &&
                                            letter.group_id !== null && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        setCancelTarget(letter)
                                                    }
                                                >
                                                    Batalkan
                                                </Button>
                                            )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </Card>
                )}
            </section>

            {issueTarget !== null && (
                <IssueLetterDialog
                    groupIds={issueTarget}
                    nextNumber={nextNumber}
                    onClose={() => {
                        setIssueTarget(null);
                        setSelected([]);
                    }}
                />
            )}

            {cancelTarget !== null && (
                <CancelLetterDialog
                    letter={cancelTarget}
                    onClose={() => setCancelTarget(null)}
                />
            )}
        </div>
    );
}
