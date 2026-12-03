import type { AssessmentForm } from '@/types/assessment';

const ROMAN = [
    'I',
    'II',
    'III',
    'IV',
    'V',
    'VI',
    'VII',
    'VIII',
    'IX',
    'X',
    'XI',
    'XII',
];

type PreviewSection = {
    title: string;
    description: string | null;
    items: { label: string; description: string | null }[];
};

export type PreviewForm = Pick<
    AssessmentForm,
    | 'title'
    | 'major_name'
    | 'uses_time_allocation'
    | 'has_attendance'
    | 'has_notes'
> & {
    sections: PreviewSection[];
};

/**
 * Precetak formulir penilaian (DESIGN -> Dokumen Cetak, Formulir penilaian).
 * Read-only on purpose: the printed copy mirrors the school form, including
 * empty identity lines and the NIK line left blank for handwriting.
 */
export function FormPreview({ form }: { form: PreviewForm }) {
    return (
        <div className="bg-print-paper p-4 font-print text-print-ink">
            <div className="mb-4 text-center">
                <p className="text-sm font-semibold tracking-wide uppercase">
                    Formulir Penilaian Prakerin
                </p>
                <p className="text-xs">{form.major_name ?? 'Jurusan'}</p>
            </div>

            <table className="mb-3 w-full border border-print-ink text-[11px]">
                <tbody>
                    {[
                        ['Nama', ''],
                        ['NIS', ''],
                        ['NISN', ''],
                        ['Kelas', ''],
                        ['No. Absen', ''],
                    ].map(([label]) => (
                        <tr key={label} className="border-b border-print-ink">
                            <th className="w-28 border-r border-print-ink px-2 py-1 text-left font-normal">
                                {label}
                            </th>
                            <td className="px-2 py-1">
                                <span className="block h-3 border-b border-dotted border-print-ink/50" />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>

            <p className="mb-1 text-[11px] font-semibold">
                Tempat Pelaksanaan Prakerin
            </p>
            <table className="mb-3 w-full border border-print-ink text-[11px]">
                <tbody>
                    <tr className="border-b border-print-ink">
                        <th className="w-32 border-r border-print-ink px-2 py-1 text-left font-normal">
                            Nama Institusi
                        </th>
                        <td className="px-2 py-1" />
                    </tr>
                    <tr className="border-b border-print-ink">
                        <th className="border-r border-print-ink px-2 py-1 text-left font-normal">
                            Waktu Pelaksanaan
                        </th>
                        <td className="px-2 py-1" />
                    </tr>
                    <tr>
                        <th className="border-r border-print-ink px-2 py-1 text-left font-normal">
                            Lama Prakerin
                        </th>
                        <td className="px-2 py-1" />
                    </tr>
                </tbody>
            </table>

            <div className="mb-2 grid grid-cols-2 gap-x-4 gap-y-1 text-[11px]">
                <p>
                    Pimpinan Industri:{' '}
                    <span className="inline-block w-24 border-b border-dotted border-print-ink" />
                </p>
                <p>
                    NIK:{' '}
                    <span className="inline-block w-28 border-b border-print-ink" />
                </p>
                <p>
                    Pembimbing Sekolah:{' '}
                    <span className="inline-block w-24 border-b border-dotted border-print-ink" />
                </p>
                <p>
                    NIP:{' '}
                    <span className="inline-block w-28 border-b border-dotted border-print-ink" />
                </p>
            </div>

            <p className="mb-1 text-[11px] font-semibold">
                Pelaksanaan praktik kerja industri meliputi:
            </p>
            <table className="w-full border-collapse border border-print-ink text-[10px]">
                <thead>
                    <tr className="border-b border-print-ink">
                        <th className="w-7 border-r border-print-ink px-1 py-1">
                            NO
                        </th>
                        <th className="border-r border-print-ink px-1 py-1">
                            Kompetensi atau Capaian
                        </th>
                        {form.uses_time_allocation && (
                            <th className="w-16 border-r border-print-ink px-1 py-1">
                                Alokasi Waktu
                            </th>
                        )}
                        <th className="w-12 border-r border-print-ink px-1 py-1">
                            Nilai
                        </th>
                        <th className="w-10 px-1 py-1">KET</th>
                    </tr>
                </thead>
                <tbody>
                    {form.sections.length === 0 && (
                        <tr>
                            <td
                                colSpan={form.uses_time_allocation ? 5 : 4}
                                className="px-2 py-4 text-center text-muted-foreground"
                            >
                                Belum ada bagian.
                            </td>
                        </tr>
                    )}

                    {form.sections.map((section, sectionIndex) => (
                        <SectionRows
                            key={`${section.title}-${sectionIndex}`}
                            number={
                                ROMAN[sectionIndex] ?? String(sectionIndex + 1)
                            }
                            section={section}
                            showTime={form.uses_time_allocation}
                        />
                    ))}
                </tbody>
            </table>

            {form.has_notes && (
                <div className="mt-3">
                    <p className="text-[11px] font-semibold">Catatan</p>
                    <div className="h-12 border border-print-ink" />
                </div>
            )}

            {form.has_attendance && (
                <div className="mt-3">
                    <p className="mb-1 text-[11px] font-semibold">Kehadiran</p>
                    <table className="w-full border border-print-ink text-[10px]">
                        <thead>
                            <tr className="border-b border-print-ink">
                                <th className="border-r border-print-ink px-2 py-1 text-left">
                                    Sakit
                                </th>
                                <th className="border-r border-print-ink px-2 py-1 text-left">
                                    Izin
                                </th>
                                <th className="border-r border-print-ink px-2 py-1 text-left">
                                    Tanpa Keterangan
                                </th>
                                <th className="border-r border-print-ink px-2 py-1 text-left">
                                    Jumlah
                                </th>
                                <th className="px-2 py-1 text-left">KET</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td className="h-5 border-r border-print-ink" />
                                <td className="h-5 border-r border-print-ink" />
                                <td className="h-5 border-r border-print-ink" />
                                <td className="h-5 border-r border-print-ink" />
                                <td className="h-5" />
                            </tr>
                        </tbody>
                    </table>
                </div>
            )}

            <div className="mt-6 flex justify-end text-[11px]">
                <div className="text-center">
                    <p>Pembimbing Industri</p>
                    <div className="h-12" />
                    <p className="border-t border-print-ink px-6 pt-1">
                        Nama &amp; Tanda Tangan
                    </p>
                </div>
            </div>
        </div>
    );
}

function SectionRows({
    number,
    section,
    showTime,
}: {
    number: string;
    section: PreviewSection;
    showTime: boolean;
}) {
    const columns = showTime ? 5 : 4;

    return (
        <>
            <tr className="border-b border-print-ink bg-muted/40">
                <td className="border-r border-print-ink px-1 py-1 text-center align-top font-semibold">
                    {number}
                </td>
                <td
                    colSpan={columns - 1}
                    className="px-1 py-1 font-semibold uppercase"
                >
                    {section.title}
                </td>
            </tr>

            {section.description && (
                <tr className="border-b border-print-ink">
                    <td className="border-r border-print-ink" />
                    <td colSpan={columns - 1} className="px-1 py-1 italic">
                        {section.description}
                    </td>
                </tr>
            )}

            {section.items.map((item, itemIndex) => (
                <tr
                    key={`${item.label}-${itemIndex}`}
                    className="border-b border-print-ink last:border-b-0"
                >
                    <td className="border-r border-print-ink px-1 py-1 text-center align-top">
                        {itemIndex + 1}
                    </td>
                    <td className="border-r border-print-ink px-1 py-1">
                        <p>{item.label}</p>
                        {item.description && (
                            <p className="mt-0.5 text-[9px] italic">
                                {item.description}
                            </p>
                        )}
                    </td>
                    {showTime && (
                        <td className="border-r border-print-ink px-1 py-1" />
                    )}
                    <td className="border-r border-print-ink px-1 py-1" />
                    <td className="px-1 py-1" />
                </tr>
            ))}
        </>
    );
}
