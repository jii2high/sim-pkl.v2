import { Link } from '@inertiajs/react';
import { AlertTriangle, Info, XCircle, type LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { DashboardNotice } from '@/types/dashboard';

const tones: Record<
    DashboardNotice['kind'],
    { wrap: string; icon: LucideIcon }
> = {
    info: {
        wrap: 'border-primary/30 bg-primary-container text-on-primary-container',
        icon: Info,
    },
    warning: {
        wrap: 'border-warning/40 bg-warning-container text-on-warning-container',
        icon: AlertTriangle,
    },
    error: {
        wrap: 'border-error/40 bg-error-container text-on-error-container',
        icon: XCircle,
    },
};

/**
 * Important notices on the student Beranda (DESIGN -> Siswa, Beranda): a
 * rejection, a letter to deliver, a revision request, a scheduled defense.
 * Each one links to where it is resolved.
 */
export function NoticeList({ notices }: { notices: DashboardNotice[] }) {
    if (notices.length === 0) {
        return null;
    }

    return (
        <section className="space-y-2" aria-label="Pemberitahuan">
            {notices.map((notice) => {
                const tone = tones[notice.kind];
                const Icon = tone.icon;

                return (
                    <Link
                        key={`${notice.kind}-${notice.title}`}
                        href={notice.href}
                        className={cn(
                            'flex items-start gap-3 rounded-lg border p-3',
                            tone.wrap,
                        )}
                    >
                        <Icon className="mt-0.5 size-4 shrink-0" aria-hidden />
                        <span className="min-w-0 space-y-0.5">
                            <span className="block text-body-sm font-medium">
                                {notice.title}
                            </span>
                            <span className="block text-label-sm opacity-90">
                                {notice.description}
                            </span>
                        </span>
                    </Link>
                );
            })}
        </section>
    );
}
