import { Link } from '@inertiajs/react';
import { copy } from '@/copy';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/**
 * Centred auth card (DESIGN -> Publik dan akun, Login): school logo, app name,
 * then the form. One column capped at 384px, comfortable on 360px.
 */
export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-4 md:p-10">
            <div className="w-full max-w-sm">
                <div className="flex flex-col gap-8">
                    <div className="flex flex-col items-center gap-4">
                        <Link
                            href={home()}
                            className="flex flex-col items-center gap-3"
                        >
                            <img
                                src="/images/logo-smkn1-kota-bekasi.png"
                                alt=""
                                width={56}
                                height={56}
                                className="size-14 object-contain"
                            />
                            <span className="flex flex-col items-center leading-tight">
                                <span className="text-headline-sm">
                                    {copy.appName}
                                </span>
                                <span className="text-body-sm text-muted-foreground">
                                    {copy.schoolName}
                                </span>
                            </span>
                            <span className="sr-only">{title}</span>
                        </Link>

                        <div className="space-y-2 text-center">
                            <h1 className="text-headline-md">{title}</h1>
                            <p className="text-body-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
