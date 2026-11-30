import { router, usePage } from '@inertiajs/react';
import { Check, ChevronsUpDown, UserCog } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenu,
    useSidebar,
} from '@/components/ui/sidebar';
import { copy } from '@/copy';
import { cn } from '@/lib/utils';
import { update } from '@/routes/active-role';

/**
 * Active-role picker for accounts holding more than one role (DESIGN ->
 * Pengalih peran). Switching reloads the whole page so the previous role's
 * client state never survives (AC-11).
 */
export function RoleSwitcher() {
    const { auth } = usePage().props;
    const { isMobile, state } = useSidebar();

    if (!auth.activeRole || auth.roles.length < 2) {
        return null;
    }

    const switchRole = (role: string) => {
        router.post(update.url(), { role });
    };

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton
                            size="lg"
                            aria-label={copy.actions.gantiPeran}
                            className="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                        >
                            <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-primary-container text-on-primary-container">
                                <UserCog className="size-4" aria-hidden />
                            </div>
                            <div className="grid flex-1 text-left text-label-md">
                                <span className="truncate text-label-sm text-muted-foreground">
                                    {copy.shell.activeRole}
                                </span>
                                <span className="truncate">
                                    {copy.roles[auth.activeRole]}
                                </span>
                            </div>
                            <ChevronsUpDown
                                className="ml-auto size-4"
                                aria-hidden
                            />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        className="w-(--radix-dropdown-menu-trigger-width) min-w-56"
                        align="start"
                        side={
                            isMobile
                                ? 'bottom'
                                : state === 'collapsed'
                                  ? 'right'
                                  : 'bottom'
                        }
                    >
                        <DropdownMenuLabel className="text-label-sm text-muted-foreground">
                            {copy.actions.pilihPeran}
                        </DropdownMenuLabel>
                        <DropdownMenuGroup>
                            {auth.roles.map((role) => (
                                <DropdownMenuItem
                                    key={role}
                                    onSelect={() => switchRole(role)}
                                    className="min-h-touch gap-2"
                                >
                                    <span className="flex size-5 items-center justify-center">
                                        <Check
                                            className={cn(
                                                'size-4 text-primary',
                                                role !== auth.activeRole &&
                                                    'invisible',
                                            )}
                                            aria-hidden
                                        />
                                    </span>
                                    <span className="flex-1">
                                        {copy.roles[role]}
                                    </span>
                                </DropdownMenuItem>
                            ))}
                        </DropdownMenuGroup>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
