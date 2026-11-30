import { Link } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { AvatarMenu } from '@/components/avatar-menu';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { copy } from '@/copy';
import type { BreadcrumbItem } from '@/types';

/**
 * 56px topbar: menu trigger, breadcrumb, notification bell, avatar
 * (DESIGN -> Layout, Navigasi). The bell links to the notification page owned
 * by task 1.6B; the unread badge arrives with it.
 */
export function AppTopbar({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItem[];
}) {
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

            <Button variant="ghost" size="icon" className="size-11" asChild>
                <Link href="/notifikasi" aria-label={copy.actions.notifikasi}>
                    <Bell className="size-5" aria-hidden />
                </Link>
            </Button>

            <AvatarMenu />
        </header>
    );
}
