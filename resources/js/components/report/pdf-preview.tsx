import { useState } from 'react';
import { ExternalLink } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { ReportVersion } from '@/types/report';

/**
 * Final report preview (DESIGN -> Pratinjau). PDFs render in an inline iframe
 * when the browser can display them; otherwise the reader opens the file in a
 * new tab. Multiple versions get a selector.
 */
export function PdfPreview({ versions }: { versions: ReportVersion[] }) {
    const latest = versions.at(-1) ?? null;
    const [selectedId, setSelectedId] = useState<number | null>(
        latest?.id ?? null,
    );

    const selected =
        versions.find((version) => version.id === selectedId) ?? latest;

    if (selected === null || selected.file === null) {
        return (
            <p className="rounded-lg border border-dashed p-4 text-center text-body-sm text-muted-foreground">
                Belum ada berkas laporan.
            </p>
        );
    }

    const canInline =
        typeof navigator !== 'undefined' && navigator.pdfViewerEnabled;

    return (
        <div className="space-y-3">
            {versions.length > 1 && (
                <div className="flex flex-wrap gap-2">
                    {versions.map((version) => (
                        <Button
                            key={version.id}
                            type="button"
                            size="sm"
                            variant={
                                version.id === selected.id
                                    ? 'default'
                                    : 'outline'
                            }
                            onClick={() => setSelectedId(version.id)}
                        >
                            v{version.version_no}
                        </Button>
                    ))}
                </div>
            )}

            {canInline ? (
                <iframe
                    title={`Pratinjau laporan v${selected.version_no}`}
                    src={selected.file.url}
                    className={cn('h-[32rem] w-full rounded-md border')}
                />
            ) : (
                <Button asChild variant="outline">
                    <a
                        href={selected.file.url}
                        target="_blank"
                        rel="noreferrer"
                    >
                        <ExternalLink aria-hidden /> Buka PDF
                    </a>
                </Button>
            )}
        </div>
    );
}
