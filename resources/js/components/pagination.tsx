import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/content';

/**
 * One pagination control for every paginated list. The server owns the links;
 * this only renders them and keeps scroll position.
 */
export function Pagination<T>({
    pagination,
    label,
    className,
}: {
    pagination: Paginated<T>;
    label: string;
    className?: string;
}) {
    if (pagination.meta.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={label}
            className={cn(
                'flex flex-wrap items-center justify-center gap-1',
                className,
            )}
        >
            {pagination.meta.links.map((link) =>
                link.url === null ? (
                    <span
                        key={link.label}
                        className="min-h-touch px-3 py-2 text-body-sm text-muted-foreground"
                        dangerouslySetInnerHTML={{ __html: link.label }}
                    />
                ) : (
                    <Button
                        key={link.label}
                        asChild
                        variant={link.active ? 'default' : 'outline'}
                        size="sm"
                    >
                        <Link
                            href={link.url}
                            preserveScroll
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    </Button>
                ),
            )}
        </nav>
    );
}
