import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import type {
    AssessmentForm,
    GradingScheme,
    MajorOption,
    YearOption,
} from '@/types/assessment';
import { FormEditorTab } from './form-editor-tab';
import { SchemeEditorTab } from './scheme-editor-tab';

const tabs = [
    { value: 'formulir', label: copy.penilaian.formulir },
    { value: 'skema', label: copy.penilaian.skema },
];

export default function KaprogAssessmentIndex({
    tab = 'formulir',
    forms,
    majors,
    years,
    selectedFormId,
    schemes,
    selectedSchemeId,
}: {
    tab?: string;
    forms: AssessmentForm[];
    majors: MajorOption[];
    years: YearOption[];
    selectedFormId: number | null;
    schemes: GradingScheme[];
    selectedSchemeId: number | null;
}) {
    return (
        <>
            <Head title={copy.penilaian.title} />

            <div className="space-y-6">
                <Heading
                    title={copy.penilaian.title}
                    description={copy.penilaian.description}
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
                                    href={`/penilaian?tab=${item.value}`}
                                    preserveScroll
                                >
                                    {item.label}
                                </Link>
                            </TabsTrigger>
                        ))}
                    </TabsList>

                    <TabsContent value="formulir" className="pt-4">
                        <FormEditorTab
                            forms={forms}
                            majors={majors}
                            years={years}
                            selectedFormId={selectedFormId}
                        />
                    </TabsContent>

                    <TabsContent value="skema" className="pt-4">
                        <SchemeEditorTab
                            schemes={schemes}
                            forms={forms}
                            majors={majors}
                            years={years}
                            selectedSchemeId={selectedSchemeId}
                        />
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}

KaprogAssessmentIndex.layout = {
    breadcrumbs: [{ title: copy.penilaian.title, href: '/penilaian' }],
};
