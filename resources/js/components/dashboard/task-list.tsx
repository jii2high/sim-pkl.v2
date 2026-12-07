import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Card } from '@/components/ui/card';
import type { DashboardTask } from '@/types/dashboard';

/**
 * DESIGN -> dashboard inbox: one row per task with its count, replacing the
 * equal-weight task cards on the Kaprog dashboard.
 */
export function TaskList({ tasks }: { tasks: DashboardTask[] }) {
    return (
        <Card className="gap-0 py-0">
            <ul className="divide-y">
                {tasks.map((task) => (
                    <li key={task.label}>
                        <Link
                            href={task.href}
                            className="flex min-h-touch items-center justify-between gap-3 p-3 hover:bg-muted/40"
                        >
                            <span className="flex min-w-0 items-center gap-3">
                                <span className="data-tabular flex size-7 shrink-0 items-center justify-center rounded-full bg-muted text-label-sm">
                                    {task.value}
                                </span>
                                <span className="text-body-sm">
                                    {task.label}
                                </span>
                            </span>
                            <ArrowRight
                                className="size-4 shrink-0 text-muted-foreground"
                                aria-hidden
                            />
                        </Link>
                    </li>
                ))}
            </ul>
        </Card>
    );
}
