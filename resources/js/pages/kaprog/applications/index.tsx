import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import { PenerimaanTab } from './penerimaan-tab';
import { VerificationTab } from './verification-tab';
import type {
    AcceptanceCard,
    ApplicationDetail,
    VerificationCard as CardData,
} from '@/types/application';
import type { Paginated } from '@/types/content';

/**
 * Kaprog Pengajuan shell (DESIGN -> Kaprog, Pengajuan). Two server-rendered
 * tabs: Verifikasi (M3) and Penerimaan (M5.1).
 */
const tabs = [
    { value: 'verifikasi', label: 'Verifikasi' },
    { value: 'penerimaan', label: copy.penerimaan.title },
];

export default function KaprogApplicationsIndex({
    applications,
    selected,
    pendingCount,
    acceptance,
    acceptanceSelected,
    tab = 'verifikasi',
}: {
    applications: Paginated<CardData>;
    selected: ApplicationDetail | null;
    pendingCount: number;
    acceptance: Paginated<AcceptanceCard> | null;
    acceptanceSelected: ApplicationDetail | null;
    tab?: string;
}) {
    return (
        <>
            <Head title={copy.nav.pengajuan} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.pengajuan}
                    description="Verifikasi dan terima pengajuan PKL siswa di jurusanmu."
                />

                <Tabs value={tab}>
                    <TabsList
                        variant="line"
                        className="w-full justify-start overflow-x-auto"
                    >
                        {tabs.map((item) => (
                            <TabsTrigger
                                key={item.value}
                                value={item.value}
                                asChild
                            >
                                <Link
                                    href={`/pengajuan?tab=${item.value}`}
                                    preserveScroll
                                >
                                    {item.label}
                                </Link>
                            </TabsTrigger>
                        ))}
                    </TabsList>

                    <TabsContent value="verifikasi" className="pt-4">
                        <VerificationTab
                            applications={applications}
                            selected={selected}
                            pendingCount={pendingCount}
                        />
                    </TabsContent>

                    <TabsContent value="penerimaan" className="pt-4">
                        <PenerimaanTab
                            acceptance={acceptance}
                            selected={acceptanceSelected}
                        />
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}

KaprogApplicationsIndex.layout = {
    breadcrumbs: [{ title: copy.nav.pengajuan, href: '/pengajuan' }],
};
