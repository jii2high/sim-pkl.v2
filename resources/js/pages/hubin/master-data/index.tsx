import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import {
    AcademicTab,
    type Assignment,
    type Classroom,
    type Major,
    type StaffOption,
    type YearOption,
} from './academic-tab';
import { CompaniesTab, type Company } from './companies-tab';
import { ExaminersTab, type Examiner } from './examiners-tab';
import { ProposalsTab } from './proposals-tab';
import { SignersTab, type Signer } from './signers-tab';
import type { CompanyProposal } from '@/types/application';

/**
 * Master Data shell (DESIGN -> Hubin, Master Data). Tab rows are additive: task
 * 2.3 registers Perusahaan, Signer Industri, and Penguji beside Akademik; the
 * "Usulan" tab reviews student-proposed companies (BR-102).
 */
const tabs = [
    { value: 'akademik', label: 'Akademik' },
    { value: 'perusahaan', label: 'Perusahaan' },
    { value: 'signer', label: 'Signer Industri' },
    { value: 'penguji', label: 'Penguji' },
    { value: 'usulan', label: 'Usulan' },
];

type Props = {
    tab: string;
    majors: Major[];
    classrooms: Classroom[];
    years: YearOption[];
    assignments: Assignment[];
    staff: StaffOption[];
    companies: Company[];
    signers: Signer[];
    examiners: Examiner[];
    proposals: CompanyProposal[];
};

export default function MasterData({
    tab,
    majors,
    classrooms,
    years,
    assignments,
    staff,
    companies,
    signers,
    examiners,
    proposals,
}: Props) {
    const active = tabs.some((item) => item.value === tab)
        ? tab
        : tabs[0].value;

    return (
        <>
            <Head title={copy.nav.masterData} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.masterData}
                    description="Data induk sekolah dan pihak industri. Perubahan tercatat di audit."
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
                                    href={`/master-data?tab=${item.value}`}
                                    preserveScroll
                                >
                                    {item.label}
                                </Link>
                            </TabsTrigger>
                        ))}
                    </TabsList>

                    <TabsContent value="akademik" className="pt-4">
                        <AcademicTab
                            majors={majors}
                            classrooms={classrooms}
                            years={years}
                            assignments={assignments}
                            staff={staff}
                        />
                    </TabsContent>

                    <TabsContent value="perusahaan" className="pt-4">
                        <CompaniesTab companies={companies} years={years} />
                    </TabsContent>

                    <TabsContent value="signer" className="pt-4">
                        <SignersTab signers={signers} companies={companies} />
                    </TabsContent>

                    <TabsContent value="penguji" className="pt-4">
                        <ExaminersTab examiners={examiners} />
                    </TabsContent>

                    <TabsContent value="usulan" className="pt-4">
                        <ProposalsTab proposals={proposals} />
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}

MasterData.layout = {
    breadcrumbs: [{ title: copy.nav.masterData, href: '/master-data' }],
};
