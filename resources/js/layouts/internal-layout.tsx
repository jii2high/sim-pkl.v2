import { usePage } from '@inertiajs/react';
import { m } from 'motion/react';
import { BottomNav } from '@/components/bottom-nav';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppTopbar } from '@/components/app-topbar';
import { SessionExpiryModal } from '@/components/session-expiry-modal';
import { copy } from '@/copy';
import { cn } from '@/lib/utils';
import type { InternalLayoutProps } from '@/types';

/**
 * Internal frame: 256px sidebar (>=1024px), burger below, 56px topbar, centred
 * 1280px content (DESIGN -> Layout, Navigasi). Every authenticated page uses it.
 */
export default function InternalLayout({
    children,
    breadcrumbs = [],
}: InternalLayoutProps) {
    const page = usePage();
    const studentOnPhone = page.props.auth.activeRole === 'siswa';

    return (
        <AppShell variant="sidebar">
            <a
                href="#konten"
                className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-card focus:px-4 focus:py-2 focus:text-label-md focus:shadow-md"
            >
                {copy.shell.skipToContent}
            </a>

            <AppSidebar />

            <AppContent variant="sidebar" className="min-w-0 overflow-x-clip">
                <AppTopbar breadcrumbs={breadcrumbs} />

                <div
                    id="konten"
                    className={cn(
                        'mx-auto w-full max-w-content flex-1 px-4 py-4 lg:px-8 lg:py-6',
                        studentOnPhone &&
                            'pb-[calc(var(--spacing-bottom-nav)+var(--spacing-md)+env(safe-area-inset-bottom))] lg:pb-6',
                    )}
                >
                    <m.div
                        key={page.component}
                        className="min-w-0"
                        initial={{ opacity: 0, y: 8 }}
                        animate={{ opacity: 1, y: 0 }}
                        transition={{ duration: 0.2, ease: 'easeOut' }}
                    >
                        {children}
                    </m.div>
                </div>
            </AppContent>

            <BottomNav />

            <SessionExpiryModal />
        </AppShell>
    );
}
