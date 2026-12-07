import { Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { copy } from '@/copy';
import { beranda, home, login } from '@/routes';
import { index as faqIndex } from '@/routes/faq';
import { Button } from '@/components/ui/button';

/**
 * Public frame: landing, FAQ, and document verification (DESIGN -> Publik).
 * No sidebar; one header action. A signed-in visitor gets a direct way back
 * to the role inbox instead of the login page.
 */
export default function PublicLayout({ children }: PropsWithChildren) {
    const signedIn = Boolean(usePage().props.auth?.user);

    return (
        <div className="flex min-h-svh flex-col bg-background">
            <header className="border-b border-border bg-card">
                <div className="mx-auto flex h-topbar w-full max-w-content items-center justify-between gap-4 px-4 lg:px-8">
                    <Link
                        href={home()}
                        className="flex min-h-touch items-center gap-2"
                    >
                        <img
                            src="/images/logo-smkn1-kota-bekasi.png"
                            alt=""
                            width={32}
                            height={32}
                            className="size-8 object-contain"
                        />
                        <span className="flex flex-col leading-tight">
                            <span className="text-label-lg">
                                {copy.appName}
                            </span>
                            <span className="text-label-sm text-muted-foreground">
                                {copy.schoolName}
                            </span>
                        </span>
                    </Link>

                    <div className="flex items-center gap-2">
                        <Button variant="ghost" asChild className="min-h-touch">
                            <Link href={faqIndex()}>FAQ</Link>
                        </Button>
                        <Button asChild className="min-h-touch">
                            <Link href={signedIn ? beranda() : login()}>
                                {signedIn ? 'Buka beranda' : copy.actions.masuk}
                            </Link>
                        </Button>
                    </div>
                </div>
            </header>

            <main
                id="konten"
                className="mx-auto w-full max-w-content flex-1 px-4 py-6 lg:px-8 lg:py-8"
            >
                {children}
            </main>

            <footer className="border-t border-border bg-card">
                <div className="mx-auto w-full max-w-content px-4 py-6 text-body-sm text-muted-foreground lg:px-8">
                    {copy.shell.footerContact}
                </div>
            </footer>
        </div>
    );
}
