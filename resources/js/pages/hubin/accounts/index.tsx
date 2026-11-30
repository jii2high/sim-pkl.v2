import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import { StaffTab, type Staff } from './staff-tab';
import { StudentsTab, type Classroom, type Student } from './students-tab';

/**
 * Akun shell (DESIGN -> Hubin, Akun). One screen, two tabs: Siswa | Guru & Staf
 * (K3). Assignment scopes stay in Master Data; this page owns identity only.
 */
const tabs = [
    { value: 'siswa', label: 'Siswa' },
    { value: 'staf', label: 'Guru & Staf' },
];

type YearOption = { id: number; name: string } | null;

type Props = {
    tab: string;
    students: Student[];
    staff: Staff[];
    classrooms: Classroom[];
    currentYear: YearOption;
};

export default function AccountsIndex({
    tab,
    students,
    staff,
    classrooms,
    currentYear,
}: Props) {
    const active = tabs.some((item) => item.value === tab)
        ? tab
        : tabs[0].value;

    return (
        <>
            <Head title={copy.nav.akun} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.akun}
                    description="Akun siswa, guru, dan staf. Undangan aktivasi berlaku 24 jam."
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
                                    href={`/akun?tab=${item.value}`}
                                    preserveScroll
                                >
                                    {item.label}
                                </Link>
                            </TabsTrigger>
                        ))}
                    </TabsList>

                    <TabsContent value="siswa" className="pt-4">
                        <StudentsTab
                            students={students}
                            classrooms={classrooms}
                            currentYear={currentYear}
                        />
                    </TabsContent>

                    <TabsContent value="staf" className="pt-4">
                        <StaffTab staff={staff} />
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}

AccountsIndex.layout = {
    breadcrumbs: [{ title: copy.nav.akun, href: '/akun' }],
};
