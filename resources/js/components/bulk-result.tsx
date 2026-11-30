import { CheckCircle2, XCircle } from 'lucide-react';
import {
    Item,
    ItemContent,
    ItemDescription,
    ItemGroup,
    ItemMedia,
    ItemTitle,
} from '@/components/ui/item';
import { cn } from '@/lib/utils';

export type BulkResultItem = {
    label: string;
    success: boolean;
    reason?: string;
};

/**
 * Per-row outcome after a bulk action (DESIGN -> Hasil aksi massal). Counts are
 * derived here so the page never formats them by hand.
 */
export function BulkResult({
    results,
    className,
}: {
    results: BulkResultItem[];
    className?: string;
}) {
    const succeeded = results.filter((result) => result.success).length;
    const failed = results.length - succeeded;

    return (
        <section aria-live="polite" className={cn('space-y-3', className)}>
            <p className="text-label-md">
                {succeeded} berhasil, {failed} gagal.
            </p>

            <ItemGroup>
                {results.map((result, index) => (
                    <Item
                        key={`${result.label}-${index}`}
                        variant="outline"
                        size="sm"
                    >
                        <ItemMedia>
                            {result.success ? (
                                <CheckCircle2
                                    className="size-5 text-success"
                                    aria-hidden
                                />
                            ) : (
                                <XCircle
                                    className="size-5 text-error"
                                    aria-hidden
                                />
                            )}
                        </ItemMedia>
                        <ItemContent>
                            <ItemTitle>{result.label}</ItemTitle>
                            <ItemDescription>
                                {result.success
                                    ? 'Berhasil diproses.'
                                    : (result.reason ??
                                      'Gagal diproses. Coba lagi atau hubungi Hubin.')}
                            </ItemDescription>
                        </ItemContent>
                    </Item>
                ))}
            </ItemGroup>
        </section>
    );
}
