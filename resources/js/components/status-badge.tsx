import {
    AlertTriangle,
    Ban,
    CalendarClock,
    CheckCircle2,
    Clock3,
    FileText,
    Info,
    MinusCircle,
    XCircle,
    type LucideIcon,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

type Tone = 'neutral' | 'info' | 'success' | 'warning' | 'error';

type StatusMeta = {
    label: string;
    tone: Tone;
    icon: LucideIcon;
};

/**
 * Status vocabulary from DESIGN -> Colors (Status dan nada badge) plus the
 * defense statuses the app stores. Every badge carries an icon and text, never
 * colour alone (DESIGN -> Aksesibilitas).
 */
const statuses: Record<string, StatusMeta> = {
    draft: { label: 'Draf', tone: 'neutral', icon: FileText },
    menunggu_verifikasi_kaprog: {
        label: 'Menunggu verifikasi Kaprog',
        tone: 'info',
        icon: Clock3,
    },
    menunggu_ttd_walas: {
        label: 'Menunggu tanda tangan wali kelas',
        tone: 'info',
        icon: Clock3,
    },
    menunggu_surat_pengantar: {
        label: 'Menunggu surat pengantar',
        tone: 'info',
        icon: Clock3,
    },
    surat_pengantar_terbit: {
        label: 'Surat pengantar terbit',
        tone: 'info',
        icon: Info,
    },
    menunggu_balasan_perusahaan: {
        label: 'Menunggu balasan perusahaan',
        tone: 'warning',
        icon: Clock3,
    },
    sedang_pkl: { label: 'Sedang PKL', tone: 'success', icon: CheckCircle2 },
    ditolak_kaprog: {
        label: 'Ditolak Kaprog',
        tone: 'error',
        icon: XCircle,
    },
    ditolak_walas: {
        label: 'Ditolak wali kelas',
        tone: 'error',
        icon: XCircle,
    },
    rejected: {
        label: 'Ditolak perusahaan',
        tone: 'error',
        icon: XCircle,
    },
    tidak_ada_balasan: {
        label: 'Tidak ada balasan',
        tone: 'neutral',
        icon: MinusCircle,
    },
    dibatalkan: { label: 'Dibatalkan', tone: 'neutral', icon: MinusCircle },
    withdrawn: {
        label: 'Mengundurkan diri',
        tone: 'neutral',
        icon: MinusCircle,
    },
    menunggu_bagian_akhir: {
        label: 'Belum Bagian Akhir',
        tone: 'neutral',
        icon: MinusCircle,
    },
    menunggu_unggah: {
        label: 'Menunggu laporan final',
        tone: 'warning',
        icon: Clock3,
    },
    dalam_pengesahan: {
        label: 'Dalam pengesahan',
        tone: 'info',
        icon: Clock3,
    },
    menunggu_revisi: {
        label: 'Menunggu revisi',
        tone: 'warning',
        icon: AlertTriangle,
    },
    legit: { label: 'Laporan sah', tone: 'success', icon: CheckCircle2 },
    berlaku: { label: 'Berlaku', tone: 'success', icon: CheckCircle2 },
    digantikan: { label: 'Digantikan', tone: 'neutral', icon: MinusCircle },
    dicabut: { label: 'Dicabut', tone: 'error', icon: XCircle },
    scheduled: { label: 'Terjadwal', tone: 'info', icon: CalendarClock },
    completed: { label: 'Selesai', tone: 'success', icon: CheckCircle2 },
    absent: { label: 'Tidak hadir', tone: 'error', icon: XCircle },
    cancelled: { label: 'Dibatalkan', tone: 'neutral', icon: Ban },
    quota_exceeded: {
        label: 'Melebihi kuota',
        tone: 'warning',
        icon: AlertTriangle,
    },
};

const toneClasses: Record<Tone, string> = {
    neutral: 'bg-neutral-container text-on-neutral-container',
    info: 'bg-primary-container text-on-primary-container',
    success: 'bg-success-container text-on-success-container',
    warning: 'bg-warning-container text-on-warning-container',
    error: 'bg-error-container text-on-error-container',
};

const fallback: StatusMeta = {
    label: 'Status tidak dikenal',
    tone: 'neutral',
    icon: MinusCircle,
};

export function StatusBadge({
    status,
    label,
    className,
}: {
    status: string;
    label?: string;
    className?: string;
}) {
    const meta = statuses[status] ?? fallback;
    const Icon = meta.icon;

    return (
        <Badge
            variant="outline"
            className={cn(
                'gap-1 rounded-full border-transparent px-2 py-1 text-label-sm',
                toneClasses[meta.tone],
                className,
            )}
        >
            <Icon className="size-3.5" aria-hidden />
            {label ?? meta.label}
        </Badge>
    );
}
