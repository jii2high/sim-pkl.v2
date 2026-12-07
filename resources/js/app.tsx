import { createInertiaApp } from '@inertiajs/react';
import { domAnimation, LazyMotion, MotionConfig } from 'motion/react';
import type { ReactNode } from 'react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import { initializeMotion, useMotion } from '@/hooks/use-motion';
import AuthLayout from '@/layouts/auth-layout';
import ErrorLayout from '@/layouts/error-layout';
import ExternalLayout from '@/layouts/external-layout';
import InternalLayout from '@/layouts/internal-layout';
import PublicLayout from '@/layouts/public-layout';

const appName = import.meta.env.VITE_APP_NAME || 'SIM PKL';

/**
 * The animation preference becomes a MotionConfig: "off" reduces every motion
 * to a fade, "on" never reduces, and "system" follows the OS setting.
 */
function MotionProvider({ children }: { children: ReactNode }) {
    const { animation } = useMotion();
    const reducedMotion =
        animation === 'off' ? 'always' : animation === 'on' ? 'never' : 'user';

    return (
        <LazyMotion features={domAnimation} strict>
            <MotionConfig reducedMotion={reducedMotion}>
                {children}
            </MotionConfig>
        </LazyMotion>
    );
}

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('public/'):
                return PublicLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('errors/'):
                return ErrorLayout;
            case name.startsWith('portal/'):
                return ExternalLayout;
            default:
                return InternalLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <MotionProvider>
                <TooltipProvider delayDuration={0}>
                    {app}
                    <Toaster />
                </TooltipProvider>
            </MotionProvider>
        );
    },
    progress: {
        color: 'var(--primary)',
    },
});

// This will set light / dark mode on load...
initializeTheme();

// This sets the animation preference and `data-motion` on load...
initializeMotion();
