import type { PropsWithChildren } from 'react';

/**
 * Minimal frame for full-page error screens: no sidebar or menu, since the
 * visitor may be signed out or lack access to the page they tried to open.
 */
export default function ErrorLayout({ children }: PropsWithChildren) {
    return (
        <div className="flex min-h-svh items-center justify-center bg-background p-6">
            <div className="w-full max-w-md">{children}</div>
        </div>
    );
}
