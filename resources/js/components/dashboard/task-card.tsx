import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import type { DashboardTask } from '@/types/dashboard';

/**
 * DESIGN -> Kartu tugas dashboard: a badge count, a title, and a direct link.
 */
export function TaskCard({ task }: { task: DashboardTask }) {
    return (
        <Card className="gap-0 py-0">
            <CardContent className="p-4">
                <Link
                    href={task.href}
                    className="flex items-center justify-between gap-3"
                >
                    <div>
                        <p className="text-headline-md font-semibold">
                            {task.value}
                        </p>
                        <p className="text-body-sm text-muted-foreground">
                            {task.label}
                        </p>
                    </div>
                    <ArrowRight
                        className="size-4 shrink-0 text-muted-foreground"
                        aria-hidden
                    />
                </Link>
            </CardContent>
        </Card>
    );
}
