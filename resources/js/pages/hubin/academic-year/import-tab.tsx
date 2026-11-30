import { Form } from '@inertiajs/react';
import { FileSpreadsheet } from 'lucide-react';
import { useState } from 'react';
import { Attachment } from '@/components/attachment';
import { DataList, type DataColumn } from '@/components/data-list';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { staff, students } from '@/routes/academic-years/import';

type YearOption = { id: number; name: string } | null;

export type ImportError = { row: number; message: string };

export type ImportRow = {
    id: number;
    import_type: string;
    status: string;
    total_rows: number;
    imported_rows: number;
    failed_rows: number;
    errors: ImportError[];
    started_at: string | null;
    finished_at: string | null;
    file_name: string | null;
};

const statusLabels: Record<string, string> = {
    queued: 'Menunggu',
    processing: 'Diproses',
    completed: 'Selesai',
    partial: 'Selesai sebagian',
    failed: 'Gagal',
};

function StatusBadge({ status }: { status: string }) {
    const label = statusLabels[status] ?? status;

    if (status === 'failed') {
        return <Badge variant="destructive">{label}</Badge>;
    }

    if (status === 'partial') {
        return <Badge variant="outline">{label}</Badge>;
    }

    if (status === 'completed') {
        return <Badge variant="secondary">{label}</Badge>;
    }

    return <Badge variant="outline">{label}</Badge>;
}

function ErrorDialog({ row }: { row: ImportRow }) {
    const [open, setOpen] = useState(false);

    if (row.errors.length === 0) {
        return <span className="text-muted-foreground">—</span>;
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="ghost" size="sm">
                    {row.failed_rows} baris gagal
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[80vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Baris yang gagal</DialogTitle>
                    <DialogDescription>
                        Perbaiki baris ini di berkas, lalu unggah ulang
                        berkasnya.
                    </DialogDescription>
                </DialogHeader>
                <ul className="divide-y text-body-sm">
                    {row.errors.map((error) => (
                        <li
                            key={`${error.row}-${error.message}`}
                            className="flex gap-3 py-2"
                        >
                            <span className="data-tabular shrink-0 text-muted-foreground">
                                Baris {error.row}
                            </span>
                            <span>{error.message}</span>
                        </li>
                    ))}
                </ul>
            </DialogContent>
        </Dialog>
    );
}

function UploadCard({
    title,
    description,
    hint,
    action,
}: {
    title: string;
    description: string;
    hint: string;
    action: ReturnType<typeof students.form>;
}) {
    return (
        <div className="space-y-4 rounded-lg border bg-card p-4">
            <div className="space-y-0.5">
                <h3 className="flex items-center gap-2 font-medium">
                    <FileSpreadsheet className="size-4" aria-hidden />
                    {title}
                </h3>
                <p className="text-body-sm text-muted-foreground">
                    {description}
                </p>
            </div>

            <Form
                {...action}
                options={{ preserveScroll: true }}
                className="space-y-4"
                resetOnSuccess
            >
                {({ processing, errors }) => (
                    <>
                        <Attachment
                            label="Berkas Excel"
                            accept=".xlsx,.csv"
                            hint={hint}
                        />
                        {errors.file && (
                            <p className="text-body-sm text-destructive">
                                {errors.file}
                            </p>
                        )}
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />} Unggah
                        </Button>
                    </>
                )}
            </Form>
        </div>
    );
}

export function ImportTab({
    imports,
    currentYear,
}: {
    imports: ImportRow[];
    currentYear: YearOption;
}) {
    const columns: DataColumn<ImportRow>[] = [
        {
            key: 'file',
            label: 'Berkas',
            render: (row) => (
                <div className="space-y-0.5">
                    <p className="font-medium">
                        {row.import_type === 'staff' ? 'Guru & Staf' : 'Siswa'}
                    </p>
                    <p className="text-body-sm break-all text-muted-foreground">
                        {row.file_name ?? '—'}
                    </p>
                </div>
            ),
        },
        {
            key: 'counts',
            label: 'Hasil',
            render: (row) => (
                <span className="data-tabular">
                    {row.imported_rows}/{row.total_rows} masuk
                </span>
            ),
        },
        {
            key: 'errors',
            label: 'Gagal',
            render: (row) => <ErrorDialog row={row} />,
        },
        {
            key: 'status',
            label: 'Status',
            render: (row) => <StatusBadge status={row.status} />,
        },
    ];

    return (
        <div className="space-y-6">
            <div className="grid gap-4 lg:grid-cols-2">
                <UploadCard
                    title="Impor siswa"
                    description={
                        currentYear === null
                            ? 'Tetapkan tahun ajaran berjalan sebelum mengimpor siswa.'
                            : `Baris masuk ke tahun ajaran berjalan: ${currentYear.name}.`
                    }
                    hint="Kolom: nis, nama, kelas, jurusan, nisn, alamat, hp, email."
                    action={students.form()}
                />
                <UploadCard
                    title="Impor guru & staf"
                    description="Identitas dan pangkat. Peran diatur setelah impor."
                    hint="Kolom: nama, email, nip, pangkat."
                    action={staff.form()}
                />
            </div>

            <div className="space-y-2">
                <h3 className="font-medium">Riwayat impor</h3>
                <DataList
                    items={imports}
                    columns={columns}
                    empty="Belum ada berkas yang diimpor."
                />
            </div>
        </div>
    );
}
