import { Link } from '@inertiajs/react';
import {
    AlertTriangle,
    Ban,
    Clock3,
    SearchX,
    ServerCrash,
    ShieldX,
    Timer,
    Wrench,
    type LucideIcon,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { login, home } from '@/routes';

type ErrorContent = {
    title: string;
    description: string;
    icon: LucideIcon;
    action: 'login' | 'home';
    actionLabel: string;
};

const content: Record<number, ErrorContent> = {
    401: {
        title: 'Sesi berakhir',
        description: 'Silakan masuk kembali untuk melanjutkan.',
        icon: Clock3,
        action: 'login',
        actionLabel: 'Masuk',
    },
    403: {
        title: 'Akses ditolak',
        description: 'Anda tidak memiliki izin untuk membuka halaman ini.',
        icon: ShieldX,
        action: 'home',
        actionLabel: 'Kembali ke beranda',
    },
    404: {
        title: 'Tidak ditemukan',
        description: 'Halaman atau data yang Anda cari tidak tersedia.',
        icon: SearchX,
        action: 'home',
        actionLabel: 'Kembali ke beranda',
    },
    409: {
        title: 'Aksi sudah diproses',
        description:
            'Permintaan ini sudah terjadi sebelumnya. Muat ulang halaman untuk melihat keadaan terbaru.',
        icon: AlertTriangle,
        action: 'home',
        actionLabel: 'Kembali ke beranda',
    },
    419: {
        title: 'Sesi kedaluwarsa',
        description:
            'Halaman sudah terlalu lama terbuka. Silakan masuk kembali untuk melanjutkan.',
        icon: Timer,
        action: 'login',
        actionLabel: 'Masuk lagi',
    },
    422: {
        title: 'Permintaan tidak dapat diproses',
        description: 'Periksa kembali data yang Anda kirim lalu coba lagi.',
        icon: Ban,
        action: 'home',
        actionLabel: 'Kembali ke beranda',
    },
    429: {
        title: 'Terlalu banyak percobaan',
        description: 'Tunggu sebentar sebelum mencoba lagi.',
        icon: Timer,
        action: 'home',
        actionLabel: 'Kembali ke beranda',
    },
    500: {
        title: 'Terjadi kesalahan',
        description:
            'Ada gangguan di server. Coba lagi beberapa saat lagi. Jika tetap terjadi, hubungi Hubin.',
        icon: ServerCrash,
        action: 'home',
        actionLabel: 'Kembali ke beranda',
    },
    503: {
        title: 'Sedang dalam pemeliharaan',
        description: 'Aplikasi sedang diperbarui. Silakan coba lagi nanti.',
        icon: Wrench,
        action: 'home',
        actionLabel: 'Kembali ke beranda',
    },
};

/**
 * Full-page error screen (TRD §7.5, DESIGN -> Pola Layar, Galat). Never shows
 * a status code or stack trace to the user.
 */
export function ErrorScreen({ status }: { status: number }) {
    const meta = content[status] ?? content[500];
    const Icon = meta.icon;
    const href = meta.action === 'login' ? login() : home();

    return (
        <div className="flex flex-col items-center gap-6 text-center">
            <div className="flex size-16 items-center justify-center rounded-full bg-error-container text-on-error-container">
                <Icon className="size-8" aria-hidden />
            </div>
            <div className="space-y-2">
                <h1 className="text-headline-lg">{meta.title}</h1>
                <p className="text-body-md text-muted-foreground">
                    {meta.description}
                </p>
            </div>
            <Button asChild className="min-h-touch">
                <Link href={href}>{meta.actionLabel}</Link>
            </Button>
        </div>
    );
}
