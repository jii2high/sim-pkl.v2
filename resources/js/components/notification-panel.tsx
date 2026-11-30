import { Link, usePage } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Button } from '@/components/ui/button';
import { copy } from '@/copy';
import { relativeTime } from '@/lib/datetime';
import { cn } from '@/lib/utils';
import { index, read, readAll } from '@/routes/notifications';

/**
 * Topbar bell with the unread count and the latest items (DESIGN -> Panel
 * notifikasi). The count is a deferred shared prop, so it reloads with every
 * visit without a real-time connection (TRD 12.3).
 */
export function NotificationPanel() {
    const feed = usePage().props.notifications ?? null;
    const unread = feed?.unread ?? 0;
    const items = feed?.items ?? [];
    const badge = unread > 9 ? '9+' : String(unread);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="relative size-11"
                    aria-label={
                        unread > 0
                            ? `${copy.actions.notifikasi}, ${unread} ${copy.notifications.unread}`
                            : copy.actions.notifikasi
                    }
                >
                    <Bell className="size-5" aria-hidden />
                    {unread > 0 && (
                        <span
                            className="absolute top-1.5 right-1.5 flex min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-label-sm text-white"
                            aria-hidden
                        >
                            {badge}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent align="end" className="w-80">
                <DropdownMenuLabel className="flex items-center justify-between gap-2">
                    <span>{copy.actions.notifikasi}</span>
                    {unread > 0 && (
                        <span className="text-body-sm font-normal text-muted-foreground">
                            {unread} {copy.notifications.unread}
                        </span>
                    )}
                </DropdownMenuLabel>
                <DropdownMenuSeparator />

                {items.length === 0 ? (
                    <p className="px-2 py-6 text-center text-body-sm text-muted-foreground">
                        {copy.notifications.emptyTitle}
                    </p>
                ) : (
                    <DropdownMenuGroup>
                        {items.map((item) => (
                            <DropdownMenuItem
                                key={item.id}
                                asChild
                                className="min-h-touch items-start"
                            >
                                <Link
                                    href={read.url(item.id)}
                                    method="post"
                                    as="button"
                                    className="w-full text-left"
                                >
                                    <span
                                        className={cn(
                                            'mt-1.5 size-2 shrink-0 rounded-full',
                                            item.read_at
                                                ? 'bg-transparent'
                                                : 'bg-primary',
                                        )}
                                        aria-hidden
                                    />
                                    <span className="min-w-0">
                                        <span className="block truncate text-label-md">
                                            {item.title}
                                        </span>
                                        <span className="block truncate text-body-sm text-muted-foreground">
                                            {relativeTime(item.created_at)}
                                        </span>
                                    </span>
                                </Link>
                            </DropdownMenuItem>
                        ))}
                    </DropdownMenuGroup>
                )}

                <DropdownMenuSeparator />

                <DropdownMenuGroup>
                    {unread > 0 && (
                        <DropdownMenuItem asChild className="min-h-touch">
                            <Link
                                href={readAll.url()}
                                method="post"
                                as="button"
                                className="w-full"
                            >
                                <CheckCheck aria-hidden />
                                {copy.actions.tandaiSemuaDibaca}
                            </Link>
                        </DropdownMenuItem>
                    )}
                    <DropdownMenuItem asChild className="min-h-touch">
                        <Link href={index.url()}>
                            {copy.notifications.viewAll}
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
