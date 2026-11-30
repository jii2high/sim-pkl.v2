import { Head, Link } from '@inertiajs/react';
import { CheckCheck } from 'lucide-react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { copy } from '@/copy';
import { relativeTime } from '@/lib/datetime';
import { cn } from '@/lib/utils';
import { read, readAll } from '@/routes/notifications';
import type { NotificationPage } from '@/types';

type Props = {
    notifications: NotificationPage;
    unread: number;
};

export default function Notifications({ notifications, unread }: Props) {
    const items = notifications.data;

    return (
        <>
            <Head title={copy.notifications.title} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title={copy.notifications.title}
                        description={copy.notifications.description}
                    />

                    {unread > 0 && (
                        <Button variant="outline" asChild>
                            <Link
                                href={readAll.url()}
                                method="post"
                                as="button"
                                preserveScroll
                            >
                                <CheckCheck aria-hidden />
                                {copy.actions.tandaiSemuaDibaca}
                            </Link>
                        </Button>
                    )}
                </div>

                {items.length === 0 ? (
                    <div className="rounded-xl border border-outline bg-card p-8 text-center">
                        <p className="text-headline-sm">
                            {copy.notifications.emptyTitle}
                        </p>
                        <p className="mt-1 text-body-sm text-muted-foreground">
                            {copy.notifications.emptyDescription}
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y divide-outline overflow-hidden rounded-xl border border-outline bg-card">
                        {items.map((item) => (
                            <li key={item.id}>
                                <Link
                                    href={read.url(item.id)}
                                    method="post"
                                    as="button"
                                    preserveScroll
                                    className="flex w-full items-start gap-3 px-4 py-4 text-left transition-colors duration-100 hover:bg-accent/50"
                                >
                                    <span
                                        className={cn(
                                            'mt-2 size-2 shrink-0 rounded-full',
                                            item.read_at
                                                ? 'bg-transparent'
                                                : 'bg-primary',
                                        )}
                                        aria-hidden
                                    />
                                    <span className="min-w-0 flex-1">
                                        <span
                                            className={cn(
                                                'block text-label-md',
                                                !item.read_at &&
                                                    'font-semibold',
                                            )}
                                        >
                                            {item.title}
                                        </span>
                                        <span className="mt-1 block text-body-sm text-muted-foreground">
                                            {item.body}
                                        </span>
                                        <span className="mt-1 block text-label-sm text-muted-foreground">
                                            {relativeTime(item.created_at)}
                                        </span>
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {(notifications.prev_page_url ??
                    notifications.next_page_url) && (
                    <nav
                        aria-label={copy.notifications.title}
                        className="flex flex-wrap items-center justify-between gap-2"
                    >
                        {notifications.prev_page_url ? (
                            <Button variant="outline" asChild>
                                <Link href={notifications.prev_page_url}>
                                    {copy.notifications.older}
                                </Link>
                            </Button>
                        ) : (
                            <span />
                        )}

                        <span className="text-body-sm text-muted-foreground">
                            Halaman {notifications.current_page} dari{' '}
                            {notifications.last_page}
                        </span>

                        {notifications.next_page_url ? (
                            <Button variant="outline" asChild>
                                <Link href={notifications.next_page_url}>
                                    {copy.notifications.newer}
                                </Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

Notifications.layout = {
    breadcrumbs: [{ title: copy.notifications.title, href: '/notifikasi' }],
};
