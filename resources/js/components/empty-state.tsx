import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * The one empty state for every list (DESIGN -> Kosong). The quiet one-line
 * form keeps the existing look; pass an icon and an action where the screen can
 * offer a next step.
 */
export function EmptyState({
    children,
    icon: Icon,
    action,
    className,
}: {
    children: ReactNode;
    icon?: LucideIcon;
    action?: ReactNode;
    className?: string;
}) {
    if (!Icon && !action) {
        return (
            <p
                className={cn(
                    'rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground',
                    className,
                )}
            >
                {children}
            </p>
        );
    }

    return (
        <div
            className={cn(
                'flex flex-col items-center gap-3 rounded-lg border border-dashed p-6 text-center md:p-8',
                className,
            )}
        >
            {Icon && (
                <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                    <Icon className="size-5" aria-hidden />
                </span>
            )}
            <p className="max-w-reading text-body-sm text-muted-foreground">
                {children}
            </p>
            {action}
        </div>
    );
}
