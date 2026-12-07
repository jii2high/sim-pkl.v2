import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import type {
    DefensePoolRow,
    DefenseScheduleRow,
    DefenseSessionRow,
    ExaminerOption,
} from '@/types/defense';
import type { GradeRow } from '@/types/grade';
import { JadwalTab } from './jadwal-tab';
import { SiswaTab } from './siswa-tab';

const tabs = [
    { value: 'siswa', label: 'Siswa' },
    { value: 'jadwal', label: 'Jadwal' },
];

export default function KaprogDefenseIndex({
    tab = 'siswa',
    pool,
    schedules,
    sessions,
    examiners,
    nilai,
}: {
    tab?: string;
    pool: DefensePoolRow[];
    schedules: DefenseScheduleRow[];
    sessions: DefenseSessionRow[];
    examiners: ExaminerOption[];
    nilai: GradeRow[];
}) {
    return (
        <>
            <Head title={copy.defense.title} />

            <div className="space-y-6">
                <Heading
                    title={copy.defense.title}
                    description="Kelola kelayakan sidang, jadwal, penguji, dan nilai jurusanmu."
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

                    <TabsContent value="siswa" className="pt-4">
                        <SiswaTab
                            nilai={nilai}
                            pool={pool}
                            schedules={schedules}
                            examiners={examiners}
                        />
                    </TabsContent>

                    <TabsContent value="jadwal" className="pt-4">
                        <JadwalTab
                            sessions={sessions}
                            pool={pool}
                            examiners={examiners}
                        />
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}

KaprogDefenseIndex.layout = {
    breadcrumbs: [{ title: copy.defense.title, href: '/sidang' }],
};
