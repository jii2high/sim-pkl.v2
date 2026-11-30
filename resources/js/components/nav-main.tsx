import { Link } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { copy } from '@/copy';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { navIcon } from '@/lib/navigation';
import type { NavItem } from '@/types';

export function NavMain({ items }: { items: NavItem[] }) {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel>{copy.shell.menu}</SidebarGroupLabel>
            <SidebarMenu>
                {items.map((item) => {
                    const Icon = navIcon(item.icon);

                    return (
                        <SidebarMenuItem key={item.title}>
                            <SidebarMenuButton
                                asChild
                                isActive={isCurrentUrl(
                                    item.href,
                                    undefined,
                                    true,
                                )}
                                tooltip={{ children: item.title }}
                                className="min-h-touch"
                            >
                                <Link href={item.href} prefetch>
                                    {Icon && <Icon aria-hidden />}
                                    <span>{item.title}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}
