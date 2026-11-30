import { X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type BulkAction = {
    label: string;
    onClick: () => void;
    variant?: 'default' | 'destructive' | 'outline';
};

/**
 * Floating bar while rows are selected (DESIGN -> Bar aksi massal). On phones
 * it sits above the Siswa bottom bar; on desktop it floats at the bottom.
 */
export function BulkActionBar({
    count,
    actions,
    onClear,
    className,
}: {
    count: number;
    actions: BulkAction[];
    onClear: () => void;
    className?: string;
}) {
    if (count === 0) {
        return null;
    }

    return (
        <div
            role="region"
            aria-label="Aksi massal"
            className={cn(
                'fixed inset-x-0 bottom-[calc(var(--spacing-bottom-nav)+env(safe-area-inset-bottom))] z-40 mx-auto w-[calc(100%-2rem)] max-w-content rounded-lg border border-border bg-card p-3 shadow-lg lg:bottom-4',
                className,
            )}
        >
            <div className="flex flex-wrap items-center gap-2">
                <p className="text-label-md">{count} dipilih</p>

                <div className="ml-auto flex flex-wrap items-center gap-2">
                    {actions.map((action) => (
                        <Button
                            key={action.label}
                            size="sm"
                            variant={action.variant ?? 'default'}
                            onClick={action.onClick}
                        >
                            {action.label}
                        </Button>
                    ))}
                    <Button
                        size="icon"
                        variant="ghost"
                        onClick={onClear}
                        aria-label="Batal pilih"
                    >
                        <X aria-hidden />
                    </Button>
                </div>
            </div>
        </div>
    );
}
