import { Link, usePage } from '@inertiajs/react';
import { copy } from '@/copy';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { bottomNav } from '@/lib/navigation';
import { cn } from '@/lib/utils';

/**
 * Bottom bar for Siswa on phones only (DESIGN -> Navigasi). Other roles keep
 * every menu behind the burger; hidden from lg upward where the sidebar shows.
 */
export function BottomNav() {
    const { auth } = usePage().props;
    const { isCurrentUrl } = useCurrentUrl();
    const items = auth.activeRole ? bottomNav[auth.activeRole] : undefined;

    if (!items || items.length === 0) {
        return null;
    }

    return (
        <nav
            aria-label={copy.shell.menu}
            className="fixed inset-x-0 bottom-0 z-30 border-t border-sidebar-border bg-card pb-[env(safe-area-inset-bottom)] lg:hidden"
        >
            <ul className="mx-auto grid max-w-md grid-cols-4">
                {items.map((item) => {
                    const active = isCurrentUrl(item.href, undefined, true);

                    return (
                        <li key={item.title}>
                            <Link
                                href={item.href}
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    'flex min-h-bottom-nav flex-col items-center justify-center gap-1 px-1 text-label-sm transition-colors duration-100',
                                    active
                                        ? 'text-primary'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {item.icon && (
                                    <item.icon className="size-5" aria-hidden />
                                )}
                                <span>{item.title}</span>
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}
