import { CheckCircle2, Circle } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { FlowMapData } from '@/types/dashboard';

/**
 * DESIGN -> Peta alur: the seven PKL stages with the student's position marked.
 * Horizontal with scroll-snap on phones; the marker carries text, not colour
 * alone.
 */
export function FlowMap({ flow }: { flow: FlowMapData }) {
    return (
        <ol
            className="flex gap-2 overflow-x-auto pb-2"
            aria-label="Peta alur PKL"
        >
            {flow.stages.map((stage) => {
                const done =
                    flow.stages.indexOf(stage) <
                    flow.stages.indexOf(flow.current);
                const current = stage === flow.current;

                return (
                    <li
                        key={stage}
                        aria-current={current ? 'step' : undefined}
                        className={cn(
                            'flex min-w-max items-center gap-2 rounded-full border px-3 py-1.5 text-label-md',
                            current &&
                                'border-primary bg-primary-container text-on-primary-container',
                            done && 'text-muted-foreground',
                        )}
                    >
                        {done ? (
                            <CheckCircle2 className="size-4" aria-hidden />
                        ) : (
                            <Circle className="size-4" aria-hidden />
                        )}
                        {stage}
                    </li>
                );
            })}
        </ol>
    );
}
