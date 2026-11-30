import { Link } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Info,
    XCircle,
    type LucideIcon,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type Tone = 'info' | 'success' | 'warning' | 'error';

type ToneMeta = {
    icon: LucideIcon;
    className: string;
};

const tones: Record<Tone, ToneMeta> = {
    info: {
        icon: Info,
        className: 'bg-primary-container text-on-primary-container',
    },
    success: {
        icon: CheckCircle2,
        className: 'bg-success-container text-on-success-container',
    },
    warning: {
        icon: AlertTriangle,
        className: 'bg-warning-container text-on-warning-container',
    },
    error: {
        icon: XCircle,
        className: 'bg-error-container text-on-error-container',
    },
};

/**
 * Page-level notice with a way to fix the cause (DESIGN -> Banner status).
 * The message always states what failed and the next step, never a code.
 */
export function StatusBanner({
    tone = 'info',
    title,
    description,
    action,
    className,
}: {
    tone?: Tone;
    title: string;
    description?: string;
    action?: { label: string; href: string };
    className?: string;
}) {
    const meta = tones[tone];
    const Icon = meta.icon;

    return (
        <div
            role={tone === 'error' ? 'alert' : 'status'}
            className={cn(
                'flex flex-col gap-3 rounded-lg p-4 sm:flex-row sm:items-start',
                meta.className,
                className,
            )}
        >
            <Icon className="mt-0.5 size-5 shrink-0" aria-hidden />
            <div className="min-w-0 flex-1 space-y-1">
                <p className="text-label-lg">{title}</p>
                {description && <p className="text-body-sm">{description}</p>}
            </div>
            {action && (
                <Button
                    asChild
                    variant="outline"
                    className="shrink-0 border-current bg-transparent"
                >
                    <Link href={action.href}>{action.label}</Link>
                </Button>
            )}
        </div>
    );
}
