import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import type {
    CertificableStudent,
    CompletionLetter,
    IssuedLetter,
    LetterGroup,
    PrincipalScan,
} from '@/types/letter';
import { SuratKeteranganTab } from './surat-keterangan-tab';
import { SuratPengantarTab } from './surat-pengantar-tab';

/**
 * Persuratan shell (DESIGN -> Hubin, Persuratan). Tab Surat Pengantar belongs
 * to task 4.2; the Surat Keterangan tab is filled by task 8.1.
 */
const tabs = [
    { value: 'pengantar', label: 'Surat Pengantar' },
    { value: 'keterangan', label: 'Surat Keterangan' },
];

export default function PersuratanIndex({
    tab,
    groups,
    letters,
    principalScan,
    nextNumber,
    eligibleStudents,
    completionLetters,
    keteranganFormatReady,
}: {
    tab: string;
    groups: LetterGroup[];
    letters: IssuedLetter[];
    principalScan: PrincipalScan | null;
    nextNumber: number;
    eligibleStudents: CertificableStudent[];
    completionLetters: CompletionLetter[];
    keteranganFormatReady: boolean;
}) {
    const active = tabs.some((item) => item.value === tab)
        ? tab
        : tabs[0].value;

    return (
        <>
            <Head title={copy.nav.persuratan} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.persuratan}
                    description="Terbitkan surat pengantar PKL per kelompok, maksimal enam siswa per surat."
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
                                    href={`/persuratan?tab=${item.value}`}
                                    preserveScroll
                                >
                                    {item.label}
                                </Link>
                            </TabsTrigger>
                        ))}
                    </TabsList>

                    <TabsContent value="pengantar" className="pt-4">
                        <SuratPengantarTab
                            groups={groups}
                            letters={letters}
                            principalScan={principalScan}
                            nextNumber={nextNumber}
                        />
                    </TabsContent>

                    <TabsContent value="keterangan" className="pt-4">
                        <SuratKeteranganTab
                            students={eligibleStudents}
                            letters={completionLetters}
                            principalScan={principalScan}
                            formatReady={keteranganFormatReady}
                        />
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}
