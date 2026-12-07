import { usePage } from '@inertiajs/react';
import { AvatarMenu } from '@/components/avatar-menu';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { HelpDialog } from '@/components/help-dialog';
import { NotificationPanel } from '@/components/notification-panel';
import { Separator } from '@/components/ui/separator';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { copy } from '@/copy';
import type { BreadcrumbItem } from '@/types';

/**
 * 56px topbar: menu trigger, breadcrumb, help (students), notification bell,
 * avatar (DESIGN -> Layout, Navigasi).
 */
export function AppTopbar({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItem[];
}) {
    const studentHelp = usePage().props.auth?.activeRole === 'siswa';

    return (
        <header className="sticky top-0 z-20 flex h-topbar shrink-0 items-center gap-2 border-b border-sidebar-border/70 bg-background/95 px-4 backdrop-blur lg:px-8">
            <SidebarTrigger
                aria-label={copy.actions.bukaMenu}
                className="-ml-1 min-h-touch min-w-touch"
            />
            <Separator orientation="vertical" className="mx-1 h-6" />

            <div className="min-w-0 flex-1">
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            {studentHelp && <HelpDialog />}

            <NotificationPanel />

            <AvatarMenu />
        </header>
    );
}
