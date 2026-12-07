import { Link } from '@inertiajs/react';
import { defineStepper } from '@stepperize/react';
import { Check } from 'lucide-react';
import { pklJourney } from '@/lib/pkl-journey';
import { cn } from '@/lib/utils';
import type { FlowMapData, FlowStage } from '@/types/dashboard';

/**
 * The seven-stage PKL journey for the student Beranda. Stepperize owns the
 * accessible list; the server owns each stage's state and this component only
 * styles it. Vertical on phones, horizontal from 1024px.
 */
const journey = defineStepper(pklJourney);

const stateStyles: Record<FlowStage['state'], string> = {
    done: 'border-success bg-success-container text-on-success-container',
    current: 'border-primary bg-primary text-primary-foreground',
    pending: 'border-border bg-muted text-muted-foreground',
};

function stateFor(flow: FlowMapData, key: string): FlowStage['state'] {
    return flow.stages.find((stage) => stage.key === key)?.state ?? 'pending';
}

export function StageStepper({ flow }: { flow: FlowMapData }) {
    return (
        <journey.Stepper.Root
            step={flow.current}
            orientation="vertical"
            className="rounded-xl border bg-card p-4"
        >
            <journey.Stepper.List className="flex flex-col gap-4 lg:flex-row lg:items-start lg:gap-2">
                {(step, index) => {
                    const state = stateFor(flow, step.id);

                    return (
                        <journey.Stepper.Item
                            key={step.id}
                            step={step.id}
                            className="flex min-w-0 items-start gap-3 lg:flex-1 lg:flex-col lg:gap-2"
                        >
                            <journey.Stepper.Indicator
                                className={cn(
                                    'flex size-7 shrink-0 items-center justify-center rounded-full border text-label-sm',
                                    stateStyles[state],
                                )}
                            >
                                {state === 'done' ? (
                                    <Check className="size-4" aria-hidden />
                                ) : (
                                    index + 1
                                )}
                            </journey.Stepper.Indicator>

                            <div className="min-w-0 space-y-0.5">
                                <journey.Stepper.Title className="block text-body-sm">
                                    <Link
                                        href={step.href}
                                        className="hover:underline"
                                    >
                                        {step.title}
                                    </Link>
                                </journey.Stepper.Title>
                                <journey.Stepper.Description className="block text-label-sm text-muted-foreground lg:hidden">
                                    {step.description}
                                </journey.Stepper.Description>
                            </div>
                        </journey.Stepper.Item>
                    );
                }}
            </journey.Stepper.List>
        </journey.Stepper.Root>
    );
}
