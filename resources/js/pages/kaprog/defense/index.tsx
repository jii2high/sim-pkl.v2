import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import type {
    DefensePoolRow,
    DefenseScheduleRow,
    ExaminerOption,
} from '@/types/defense';
import type { GradeRow } from '@/types/grade';
import { JadwalTab } from './jadwal-tab';
import { NilaiTab } from './nilai-tab';
import { PoolTab } from './pool-tab';

const tabs = [
    { value: 'pool', label: copy.defense.pool },
    { value: 'jadwal', label: copy.defense.jadwal },
    { value: 'nilai', label: copy.defense.nilai },
];

export default function KaprogDefenseIndex({
    tab = 'pool',
    pool,
    schedules,
    examiners,
    nilai,
}: {
    tab?: string;
    pool: DefensePoolRow[];
    schedules: DefenseScheduleRow[];
    examiners: ExaminerOption[];
    nilai: GradeRow[];
}) {
    return (
        <>
            <Head title={copy.defense.title} />

            <div className="space-y-6">
                <Heading
                    title={copy.defense.title}
                    description={copy.defense.description}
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
                                    href={`/sidang?tab=${item.value}`}
                                    preserveScroll
                                >
                                    {item.label}
                                </Link>
                            </TabsTrigger>
                        ))}
                    </TabsList>

                    <TabsContent value="pool" className="pt-4">
                        <PoolTab pool={pool} examiners={examiners} />
                    </TabsContent>

                    <TabsContent value="jadwal" className="pt-4">
                        <JadwalTab
                            schedules={schedules}
                            examiners={examiners}
                        />
                    </TabsContent>

                    <TabsContent value="nilai" className="pt-4">
                        <NilaiTab rows={nilai} />
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}

KaprogDefenseIndex.layout = {
    breadcrumbs: [{ title: copy.defense.title, href: '/sidang' }],
};
