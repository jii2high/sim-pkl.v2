import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import { ImportTab, type ImportRow } from './import-tab';
import { type AcademicYear, YearTab } from './year-tab';

/**
 * Tahun Ajaran shell (DESIGN -> Hubin, Tahun Ajaran). Task 2.2 registers the
 * Impor tab beside Tahun Ajaran; each tab is its own component.
 */
const tabs = [
    { value: 'tahun-ajaran', label: 'Tahun Ajaran' },
    { value: 'impor', label: 'Impor' },
];

type Props = {
    tab: string;
    years: AcademicYear[];
    imports: ImportRow[];
    currentYear: { id: number; name: string } | null;
};

export default function AcademicYearIndex({
    tab,
    years,
    imports,
    currentYear,
}: Props) {
    const active = tabs.some((item) => item.value === tab)
        ? tab
        : tabs[0].value;

    return (
        <>
            <Head title={copy.nav.tahunAjaran} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.tahunAjaran}
                    description="Periode PKL, kunci pengajuan, dan impor data siswa."
                />

                <Tabs value={active}>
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
                                    href={`/tahun-ajaran?tab=${item.value}`}
                                    preserveScroll
                                >
                                    {item.label}
                                </Link>
                            </TabsTrigger>
                        ))}
                    </TabsList>

                    <TabsContent value="tahun-ajaran" className="pt-4">
                        <YearTab years={years} />
                    </TabsContent>

                    <TabsContent value="impor" className="pt-4">
                        <ImportTab
                            imports={imports}
                            currentYear={currentYear}
                        />
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}

AcademicYearIndex.layout = {
    breadcrumbs: [{ title: copy.nav.tahunAjaran, href: '/tahun-ajaran' }],
};
