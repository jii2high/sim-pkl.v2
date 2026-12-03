import { Download } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import type { AcademicYearOption } from '@/types/audit';

/**
 * DESIGN -> Hubin, Laporan tab Ekspor Akreditasi (M8.4, BR-61). Pick one
 * academic year and download the Excel file; the server starts the download
 * only after the workbook is written (AC-44).
 */
export function EksporAkreditasiTab({
    academicYears,
}: {
    academicYears: AcademicYearOption[];
}) {
    const [yearId, setYearId] = useState<number | ''>(
        academicYears[0]?.id ?? '',
    );

    return (
        <Card>
            <CardContent className="space-y-4 p-4">
                <p className="text-body-sm text-muted-foreground">
                    Ekspor memuat semua pengajuan pada tahun ajaran terpilih
                    kecuali draf, beserta nomor surat dan nilai akhir yang sudah
                    dirilis.
                </p>

                <form
                    method="get"
                    action="/laporan/ekspor"
                    className="flex flex-wrap items-end gap-3"
                >
                    <div className="grid gap-1">
                        <label htmlFor="export-year" className="text-label-lg">
                            Tahun ajaran
                        </label>
                        <select
                            id="export-year"
                            name="academic_year_id"
                            value={yearId}
                            onChange={(event) =>
                                setYearId(
                                    event.target.value === ''
                                        ? ''
                                        : Number(event.target.value),
                                )
                            }
                            className="min-h-touch rounded-md border bg-background px-3 py-2 text-body-sm"
                            required
                        >
                            {academicYears.length === 0 && (
                                <option value="">Belum ada tahun ajaran</option>
                            )}
                            {academicYears.map((year) => (
                                <option key={year.id} value={year.id}>
                                    {year.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <Button
                        type="submit"
                        disabled={yearId === '' || academicYears.length === 0}
                    >
                        <Download className="size-4" aria-hidden />
                        Unduh Excel
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}
