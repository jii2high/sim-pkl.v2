import '@inertiajs/core';
import type { Auth } from '@/types/auth';
import type { NavItem } from '@/types/navigation';
import type { NotificationFeed } from '@/types/notifications';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            navigation: { items: NavItem[]; bottom: NavItem[] };
            /** Deferred; undefined until the follow-up request resolves. */
            notifications?: NotificationFeed | null;
            session: { expiresAt: number };
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
