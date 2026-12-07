import { m } from 'motion/react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * A short opacity + rise entrance. Used in small staggered groups (max eight
 * items) so a dashboard does not appear all at once (DESIGN -> Motion).
 */
export function FadeIn({
    children,
    delay = 0,
    className,
}: {
    children: ReactNode;
    delay?: number;
    className?: string;
}) {
    return (
        <m.div
            className={cn(className)}
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.2, delay, ease: 'easeOut' }}
        >
            {children}
        </m.div>
    );
}
