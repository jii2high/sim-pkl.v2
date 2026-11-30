import { LayoutDashboard } from 'lucide-react';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { copy } from '@/copy';

/**
 * Frame-only dashboard body for M1. Task 8.3 replaces it with the role inbox;
 * every page keeps its own file so the menus and routes already line up.
 */
export function DashboardEmpty({
    title = copy.empty.dashboardTitle,
    description = copy.empty.dashboardDescription,
}: {
    title?: string;
    description?: string;
}) {
    return (
        <Empty className="border border-border bg-card">
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <LayoutDashboard aria-hidden />
                </EmptyMedia>
                <EmptyTitle>{title}</EmptyTitle>
                <EmptyDescription>{description}</EmptyDescription>
            </EmptyHeader>
        </Empty>
    );
}
