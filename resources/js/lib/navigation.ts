import {
    Award,
    Building2,
    CalendarDays,
    ClipboardCheck,
    FileCheck2,
    FileText,
    FolderOpen,
    GraduationCap,
    Home,
    LayoutDashboard,
    MessagesSquare,
    Network,
    PenLine,
    Settings,
    ShieldCheck,
    Users,
    type LucideIcon,
} from 'lucide-react';

/**
 * Icon names come from config/navigation.php. Menus are server props now, so
 * the client only maps the agreed names to one icon family.
 */
export const navIcons: Record<string, LucideIcon> = {
    award: Award,
    'building-2': Building2,
    'calendar-days': CalendarDays,
    'clipboard-check': ClipboardCheck,
    'file-check-2': FileCheck2,
    'file-text': FileText,
    'folder-open': FolderOpen,
    'graduation-cap': GraduationCap,
    home: Home,
    'layout-dashboard': LayoutDashboard,
    'messages-square': MessagesSquare,
    network: Network,
    'pen-line': PenLine,
    settings: Settings,
    'shield-check': ShieldCheck,
    users: Users,
};

export function navIcon(name: string | null | undefined): LucideIcon | null {
    return (name && navIcons[name]) || null;
}
