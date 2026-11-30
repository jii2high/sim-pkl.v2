import { Link, usePage } from '@inertiajs/react';
import { LogOut, UserRound } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { copy } from '@/copy';
import { useInitials } from '@/hooks/use-initials';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';

/**
 * Topbar avatar opening Profil and Keluar (DESIGN -> Menu avatar). Shown on
 * every internal page and every screen size.
 */
export function AvatarMenu() {
    const { auth } = usePage().props;
    const getInitials = useInitials();

    if (!auth.user) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-11 rounded-full p-1"
                    aria-label={copy.actions.profil}
                >
                    <Avatar className="size-8">
                        <AvatarImage
                            src={auth.user.avatar}
                            alt={auth.user.name}
                        />
                        <AvatarFallback className="bg-primary-container text-label-md text-on-primary-container">
                            {getInitials(auth.user.name)}
                        </AvatarFallback>
                    </Avatar>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent className="w-64" align="end">
                <DropdownMenuLabel className="font-normal">
                    <span className="block truncate text-label-md">
                        {auth.user.name}
                    </span>
                    <span className="block truncate text-body-sm text-muted-foreground">
                        {auth.activeRole
                            ? copy.roles[auth.activeRole]
                            : auth.user.email}
                    </span>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuGroup>
                    <DropdownMenuItem asChild className="min-h-touch">
                        <Link href={edit()} prefetch>
                            <UserRound aria-hidden />
                            {copy.actions.profil}
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuGroup>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild className="min-h-touch">
                    <Link
                        href={logout.url()}
                        method="post"
                        as="button"
                        className="w-full"
                    >
                        <LogOut aria-hidden />
                        {copy.actions.keluar}
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
