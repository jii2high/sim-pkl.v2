import {
    Award,
    Building2,
    CalendarDays,
    ClipboardCheck,
    FileCheck2,
    FileText,
    FolderOpen,
    GraduationCap,
    Home,
    LayoutDashboard,
    MessagesSquare,
    Network,
    PenLine,
    Settings,
    ShieldCheck,
    Users,
    type LucideIcon,
} from 'lucide-react';
import { copy } from '@/copy';
import type { NavItem } from '@/types/navigation';
import type { RoleKey } from '@/types/auth';

export type RoleMenu = {
    /** Label from copy, never a literal in a component. */
    items: NavItem[];
};

const item = (
    title: string,
    href: string,
    icon: LucideIcon,
    isActive = false,
): NavItem => ({ title, href, icon, isActive });

/**
 * Menu per peran (DESIGN -> Navigasi). Paths are the Indonesian URLs the
 * milestone tasks add; only `/beranda` exists in M1, the rest arrive with
 * their owning module. Keep this the single source for sidebar and bottom nav.
 */
export const menus: Record<RoleKey, RoleMenu> = {
    siswa: {
        items: [
            item(copy.nav.beranda, '/beranda', Home),
            item(copy.nav.pengajuan, '/pengajuan', FileText),
            item(copy.nav.dokumenSaya, '/dokumen-saya', FolderOpen),
            item(copy.nav.bimbingan, '/bimbingan', MessagesSquare),
            item(copy.nav.laporan, '/laporan', ClipboardCheck),
            item(copy.nav.sidang, '/sidang', CalendarDays),
            item(copy.nav.nilai, '/nilai', Award),
        ],
    },
    wali_kelas: {
        items: [
            item(copy.nav.dashboard, '/beranda', LayoutDashboard),
            item(copy.nav.gateTtd, '/gate-ttd', PenLine),
            item(copy.nav.monitoring, '/monitoring', Users),
        ],
    },
    guru_pembimbing: {
        items: [
            item(copy.nav.dashboard, '/beranda', LayoutDashboard),
            item(copy.nav.bimbingan, '/bimbingan', MessagesSquare),
            item(copy.nav.suratTugas, '/surat-tugas', FileCheck2),
            item(copy.nav.penilaian, '/penilaian', Award),
        ],
    },
    kaprog: {
        items: [
            item(copy.nav.dashboard, '/beranda', LayoutDashboard),
            item(copy.nav.pengajuan, '/pengajuan', FileText),
            item(copy.nav.plotting, '/plotting', Network),
            item(copy.nav.suratTugas, '/surat-tugas', FileCheck2),
            item(copy.nav.laporan, '/laporan', ClipboardCheck),
            item(copy.nav.sidang, '/sidang', CalendarDays),
            item(copy.nav.penilaian, '/penilaian', Award),
        ],
    },
    hubin: {
        items: [
            item(copy.nav.dashboard, '/beranda', LayoutDashboard),
            item(copy.nav.masterData, '/master-data', Building2),
            item(copy.nav.akun, '/akun', Users),
            item(copy.nav.tahunAjaran, '/tahun-ajaran', GraduationCap),
            item(copy.nav.persuratan, '/persuratan', FileText),
            item(copy.nav.tindakLanjut, '/tindak-lanjut', ShieldCheck),
            item(copy.nav.faq, '/faq', MessagesSquare),
            item(copy.nav.laporan, '/laporan', ClipboardCheck),
            item(copy.nav.pengaturan, '/pengaturan', Settings),
        ],
    },
    kepala_sekolah: {
        items: [
            item(copy.nav.dashboard, '/beranda', LayoutDashboard),
            item(copy.nav.ttd, '/ttd', PenLine),
            item(copy.nav.riwayat, '/riwayat', FileCheck2),
        ],
    },
};

/** Four main items for the Siswa bottom bar; the rest stays in the burger menu. */
export const bottomNav: Partial<Record<RoleKey, NavItem[]>> = {
    siswa: [
        item(copy.nav.beranda, '/beranda', Home),
        item(copy.nav.pengajuan, '/pengajuan', FileText),
        item(copy.nav.bimbingan, '/bimbingan', MessagesSquare),
        item(copy.nav.laporan, '/laporan', ClipboardCheck),
    ],
};
