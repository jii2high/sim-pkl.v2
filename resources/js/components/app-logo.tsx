import { copy } from '@/copy';

export default function AppLogo() {
    return (
        <>
            <img
                src="/images/logo-smkn1-kota-bekasi.png"
                alt=""
                width={32}
                height={32}
                className="size-8 shrink-0 object-contain"
            />
            <div className="ml-1 grid flex-1 text-left">
                <span className="truncate text-label-lg leading-tight">
                    {copy.appName}
                </span>
                <span className="truncate text-label-sm text-muted-foreground">
                    {copy.schoolName}
                </span>
            </div>
        </>
    );
}
