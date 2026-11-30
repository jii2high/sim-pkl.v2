import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { copy } from '@/copy';
import { home } from '@/routes';
import { Button } from '@/components/ui/button';

/**
 * External portal frame: no internal menu, logo header, always-visible finish
 * action, one column capped at the 720px reading width (DESIGN -> Portal
 * eksternal).
 */
export default function ExternalLayout({ children }: PropsWithChildren) {
    return (
        <div className="flex min-h-svh flex-col bg-background">
            <header className="border-b border-border bg-card">
                <div className="mx-auto flex h-topbar w-full max-w-reading items-center justify-between gap-4 px-4">
                    <div className="flex min-w-0 items-center gap-2">
                        <img
                            src="/images/logo-smkn1-kota-bekasi.png"
                            alt=""
                            width={32}
                            height={32}
                            className="size-8 shrink-0 object-contain"
                        />
                        <span className="flex min-w-0 flex-col leading-tight">
                            <span className="truncate text-label-lg">
                                {copy.appName}
                            </span>
                            <span className="truncate text-label-sm text-muted-foreground">
                                {copy.schoolName}
                            </span>
                        </span>
                    </div>

                    <Button variant="outline" asChild className="min-h-touch">
                        <Link href={home()}>{copy.actions.selesai}</Link>
                    </Button>
                </div>
            </header>

            <main
                id="konten"
                className="mx-auto w-full max-w-reading flex-1 px-4 py-6"
            >
                {children}
            </main>
        </div>
    );
}
