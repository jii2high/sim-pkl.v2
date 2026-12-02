import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import { BebanGuruTab } from './beban-guru-tab';
import { PerluPlottingTab } from './perlu-plotting-tab';
import type {
    PlottingCandidate,
    TeacherOption,
    WorkloadRow,
} from '@/types/supervision';

const tabs = [
    { value: 'perlu-plotting', label: copy.plotting.need },
    { value: 'beban-guru', label: copy.plotting.workload },
];

export default function PlottingIndex({
    tab = 'perlu-plotting',
    candidates,
    workload,
    teachers,
}: {
    tab?: string;
    candidates: PlottingCandidate[];
    workload: WorkloadRow[];
    teachers: TeacherOption[];
}) {
    return (
        <>
            <Head title={copy.plotting.title} />

            <div className="space-y-6">
                <Heading
                    title={copy.plotting.title}
                    description={copy.plotting.description}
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
                                    href={`/plotting?tab=${item.value}`}
                                    preserveScroll
                                >
                                    {item.label}
                                </Link>
                            </TabsTrigger>
                        ))}
                    </TabsList>

                    <TabsContent value="perlu-plotting" className="pt-4">
                        <PerluPlottingTab
                            candidates={candidates}
                            teachers={teachers}
                        />
                    </TabsContent>

                    <TabsContent value="beban-guru" className="pt-4">
                        <BebanGuruTab workload={workload} />
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}

PlottingIndex.layout = {
    breadcrumbs: [{ title: copy.nav.plotting, href: '/plotting' }],
};
