import { Download, FileText, MessageSquare } from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { GuidanceEntry } from '@/types/supervision';

function formatDateTime(value: string | null): string {
    if (value === null) {
        return '-';
    }

    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

/**
 * One guidance interaction. A PDF opens inline (the streamer decides), Word
 * downloads as the original file (AC-75).
 */
export function GuidanceEntryItem({
    entry,
    footer,
}: {
    entry: GuidanceEntry;
    footer?: ReactNode;
}) {
    const archived = entry.archived_at !== null;

    return (
        <div
            className={cn(
                'space-y-2 rounded-lg border p-3',
                archived && 'opacity-70',
            )}
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="flex items-center gap-2 text-body-sm font-medium">
                    <FileText
                        className="size-4 text-muted-foreground"
                        aria-hidden
                    />
                    {entry.student_file?.name ?? 'Berkas bimbingan'}
                </p>
                {archived && (
                    <Badge variant="outline" className="text-label-sm">
                        Arsip
                    </Badge>
                )}
            </div>

            <p className="text-body-sm text-muted-foreground">
                Diunggah {formatDateTime(entry.uploaded_at)}
            </p>

            {entry.student_note && (
                <p className="text-body-sm whitespace-pre-line">
                    {entry.student_note}
                </p>
            )}

            {entry.student_file && (
                <a
                    className="inline-flex items-center gap-2 text-body-sm font-medium text-primary underline"
                    href={entry.student_file.url}
                    target="_blank"
                    rel="noreferrer"
                >
                    <Download className="size-4" aria-hidden />
                    {entry.student_file.extension === 'pdf'
                        ? 'Buka PDF'
                        : 'Unduh berkas asli'}
                </a>
            )}

            {entry.replied_at !== null && (
                <div className="rounded-md bg-muted/50 p-2">
                    <p className="flex items-center gap-2 text-label-sm text-muted-foreground">
                        <MessageSquare className="size-3.5" aria-hidden />
                        Umpan balik guru · {formatDateTime(entry.replied_at)}
                    </p>
                    {entry.teacher_feedback && (
                        <p className="text-body-sm whitespace-pre-line">
                            {entry.teacher_feedback}
                        </p>
                    )}
                    {entry.feedback_file && (
                        <a
                            className="text-body-sm font-medium text-primary underline"
                            href={entry.feedback_file.url}
                            target="_blank"
                            rel="noreferrer"
                        >
                            {entry.feedback_file.name}
                        </a>
                    )}
                </div>
            )}

            {footer}
        </div>
    );
}
