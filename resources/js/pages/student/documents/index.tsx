import { Head } from '@inertiajs/react';
import { FileText } from 'lucide-react';
import Heading from '@/components/heading';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { copy } from '@/copy';
import { formatDate } from '@/lib/datetime';
import type { StudentDocument } from '@/types/letter';

const typeLabels: Record<string, string> = {
    pengantar: 'Surat Pengantar',
    tugas_pembimbing: 'Surat Tugas Pembimbing',
    tugas_visitasi: 'Surat Tugas Visitasi',
    keterangan: 'Surat Keterangan PKL',
};

/**
 * Dokumen Saya (DESIGN -> Siswa, BR-79). A replaced letter stays visible,
 * greyed out with the "Digantikan" badge; the replacement is newer, so it sits
 * above it in the issued-date order.
 */
export default function DocumentsIndex({
    letters,
}: {
    letters: StudentDocument[];
}) {
    return (
        <>
            <Head title={copy.nav.dokumenSaya} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.dokumenSaya}
                    description="Surat dan dokumen PKL milikmu. PDF dapat diunduh segera setelah terbit."
                />

                {letters.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Belum ada dokumen. Surat pengantar muncul di sini
                        setelah Hubin menerbitkannya.
                    </p>
                ) : (
                    <div className="space-y-3">
                        {letters.map((letter) => {
                            const replaced = letter.status === 'digantikan';

                            return (
                                <Card
                                    key={letter.id}
                                    className={replaced ? 'opacity-60' : ''}
                                >
                                    <CardContent className="flex flex-wrap items-center justify-between gap-3 p-4">
                                        <div className="flex items-start gap-3">
                                            <FileText
                                                className="mt-0.5 size-5 shrink-0 text-muted-foreground"
                                                aria-hidden
                                            />
                                            <div className="space-y-1">
                                                <p className="font-medium">
                                                    {typeLabels[letter.type] ??
                                                        'Dokumen'}
                                                </p>
                                                <p className="text-body-sm break-words text-muted-foreground">
                                                    {letter.number}
                                                </p>
                                                <p className="text-body-sm text-muted-foreground">
                                                    Terbit{' '}
                                                    {formatDate(
                                                        letter.issued_at,
                                                    )}
                                                </p>
                                                {letter.replaced_by && (
                                                    <p className="text-body-sm text-muted-foreground">
                                                        Digantikan oleh{' '}
                                                        {letter.replaced_by}
                                                    </p>
                                                )}
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2">
                                            <StatusBadge
                                                status={letter.status}
                                            />
                                            <Button
                                                asChild
                                                variant={
                                                    replaced
                                                        ? 'outline'
                                                        : 'default'
                                                }
                                                size="sm"
                                            >
                                                <a href={letter.download_url}>
                                                    Unduh
                                                </a>
                                            </Button>
                                        </div>
                                    </CardContent>
                                </Card>
                            );
                        })}
                    </div>
                )}
            </div>
        </>
    );
}
