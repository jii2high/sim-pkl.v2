import { CheckCircle2 } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * Replied-interaction counter (BR-21, AC-26). The server owns `can_mark_final`;
 * this only renders the count.
 */
export function GuidanceCounter({
    replied,
    required,
}: {
    replied: number;
    required: number;
}) {
    const full = replied >= required;

    return (
        <div className="space-y-1.5">
            <p className="flex items-center gap-2 text-body-sm font-medium">
                {full && (
                    <CheckCircle2 className="size-4 text-success" aria-hidden />
                )}
                {replied}/{required} interaksi berbalas
            </p>
            <div
                className="flex gap-0.5"
                role="img"
                aria-label={`${replied} dari ${required} interaksi berbalas`}
            >
                {Array.from({ length: required }, (_, index) => (
                    <span
                        key={index}
                        className={cn(
                            'h-2 flex-1 rounded-full',
                            index < replied ? 'bg-primary' : 'bg-muted',
                        )}
                    />
                ))}
            </div>
        </div>
    );
}
