import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import { VerificationTab } from './verification-tab';
import type {
    ApplicationDetail,
    VerificationCard as CardData,
} from '@/types/application';
import type { Paginated } from '@/types/content';

/**
 * Kaprog Pengajuan shell (DESIGN -> Kaprog, Pengajuan). M3 registers only the
 * Verifikasi tab; Penerimaan arrives in task 5.1 as its own tab component.
 */
const tabs = [{ value: 'verifikasi', label: 'Verifikasi' }];

export default function KaprogApplicationsIndex({
    applications,
    selected,
    pendingCount,
}: {
    applications: Paginated<CardData>;
    selected: ApplicationDetail | null;
    pendingCount: number;
}) {
    return (
        <>
            <Head title={copy.nav.pengajuan} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.pengajuan}
                    description="Verifikasi pengajuan PKL siswa di jurusanmu."
                />

                <Tabs value="verifikasi">
                    <TabsList
                        variant="line"
                        className="w-full justify-start overflow-x-auto"
                    >
                        {tabs.map((tab) => (
                            <TabsTrigger
                                key={tab.value}
                                value={tab.value}
                                asChild
                            >
                                <Link
                                    href={`/pengajuan?tab=${tab.value}`}
                                    preserveScroll
                                >
                                    {tab.label}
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
                </Tabs>
            </div>
        </>
    );
}

KaprogApplicationsIndex.layout = {
    breadcrumbs: [{ title: copy.nav.pengajuan, href: '/pengajuan' }],
};
