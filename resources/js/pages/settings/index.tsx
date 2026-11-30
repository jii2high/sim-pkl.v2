import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import {
    edit,
    letterCounter,
    principalSignature,
    update,
} from '@/routes/settings';

type Limit = {
    label: string;
    min: number;
    max: number;
};

type FormatKind = 'pengantar' | 'tugas' | 'keterangan';

type Props = {
    values: Record<string, number | string | null>;
    limits: Record<string, Limit>;
    formats: Record<FormatKind, { value: string | null; example: string }>;
    signature: {
        name: string;
        url: string;
        uploadedAt: string | null;
    } | null;
    counter: {
        academicYear: string | null;
        lastNumber: number;
        lastUsedNumber: number;
    };
};

const formatLabels: Record<FormatKind, string> = {
    pengantar: 'Surat pengantar',
    tugas: 'Surat tugas',
    keterangan: 'Surat keterangan PKL',
};

export default function Settings({
    values,
    limits,
    formats,
    signature,
    counter,
}: Props) {
    const [scanName, setScanName] = useState<string | null>(null);

    return (
        <>
            <Head title={copy.nav.pengaturan} />

            <div className="space-y-8">
                <Heading
                    title={copy.nav.pengaturan}
                    description="Nilai berlaku untuk surat dan proses yang dibuat setelah disimpan."
                />

                <section className="max-w-2xl space-y-4">
                    <div className="space-y-1">
                        <h2 className="text-headline-sm">
                            Batas dan masa berlaku
                        </h2>
                        <p className="text-body-sm text-muted-foreground">
                            Perubahan tercatat di audit dan tidak mengubah data
                            yang sudah terbit.
                        </p>
                    </div>

                    <Form
                        {...update.form()}
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    {Object.entries(limits).map(
                                        ([key, limit]) => (
                                            <div
                                                key={key}
                                                className="grid gap-2"
                                            >
                                                <Label htmlFor={key}>
                                                    {limit.label}
                                                </Label>
                                                <Input
                                                    id={key}
                                                    name={key}
                                                    type="number"
                                                    min={limit.min}
                                                    max={limit.max}
                                                    defaultValue={
                                                        values[key] ?? ''
                                                    }
                                                    required
                                                />
                                                <p className="text-body-sm text-muted-foreground">
                                                    {limit.min}–{limit.max}
                                                </p>
                                                <InputError
                                                    message={errors[key]}
                                                />
                                            </div>
                                        ),
                                    )}
                                </div>

                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Simpan batas dan masa berlaku
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <Separator />

                <section className="max-w-2xl space-y-4">
                    <div className="space-y-1">
                        <h2 className="text-headline-sm">Format nomor surat</h2>
                        <p className="text-body-sm text-muted-foreground">
                            Token <code>{'{no}'}</code> adalah nomor urut,{' '}
                            <code>{'{no:4}'}</code> mengisi nol sampai empat
                            digit, dan <code>{'{sisipan}'}</code> menjadi kosong
                            atau titik dan sisipan.
                        </p>
                    </div>

                    <Form
                        {...update.form()}
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                {(Object.keys(formats) as FormatKind[]).map(
                                    (kind) => (
                                        <div key={kind} className="grid gap-2">
                                            <Label htmlFor={`format_${kind}`}>
                                                {formatLabels[kind]}
                                            </Label>
                                            <Input
                                                id={`format_${kind}`}
                                                name={`format_${kind}`}
                                                defaultValue={
                                                    formats[kind].value ?? ''
                                                }
                                                required
                                            />
                                            <p className="text-body-sm text-muted-foreground">
                                                Contoh:{' '}
                                                {formats[kind].example || '—'}
                                            </p>
                                            <InputError
                                                message={
                                                    errors[`format_${kind}`]
                                                }
                                            />
                                        </div>
                                    ),
                                )}

                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Simpan format nomor
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <Separator />

                <section className="max-w-2xl space-y-4">
                    <div className="space-y-1">
                        <h2 className="text-headline-sm">
                            Scan TTD Kepala Sekolah
                        </h2>
                        <p className="text-body-sm text-muted-foreground">
                            Berkas PNG atau JPG maksimal 5 MB. Surat tidak dapat
                            diterbitkan tanpa scan ini.
                        </p>
                    </div>

                    {signature ? (
                        <div className="space-y-2 rounded-lg border bg-card p-4">
                            <a
                                href={signature.url}
                                target="_blank"
                                rel="noreferrer"
                                className="block w-fit"
                            >
                                <img
                                    src={signature.url}
                                    alt="Scan tanda tangan Kepala Sekolah"
                                    className="h-24 w-auto rounded border bg-white object-contain p-1"
                                />
                            </a>
                            <p className="text-body-sm text-muted-foreground">
                                {signature.name}
                            </p>
                        </div>
                    ) : (
                        <p className="text-body-sm text-muted-foreground">
                            Belum ada scan yang diunggah.
                        </p>
                    )}

                    <Form
                        {...principalSignature.form()}
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="signature">
                                        Unggah scan baru
                                    </Label>
                                    <Input
                                        id="signature"
                                        name="signature"
                                        type="file"
                                        accept="image/png,image/jpeg"
                                        required
                                        className="peer sr-only"
                                        onChange={(event) =>
                                            setScanName(
                                                event.target.files?.[0]?.name ??
                                                    null,
                                            )
                                        }
                                    />
                                    <div className="flex flex-wrap items-center gap-3">
                                        <Label
                                            htmlFor="signature"
                                            className="inline-flex min-h-touch cursor-pointer items-center rounded-md border border-input bg-background px-4 text-label-md shadow-xs peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ring hover:bg-accent"
                                        >
                                            Pilih berkas
                                        </Label>
                                        <span className="text-body-sm text-muted-foreground">
                                            {scanName ??
                                                'Belum ada berkas dipilih.'}
                                        </span>
                                    </div>
                                    <InputError message={errors.signature} />
                                </div>

                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Simpan scan TTD
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <Separator />

                <section className="max-w-2xl space-y-4">
                    <div className="space-y-1">
                        <h2 className="text-headline-sm">
                            Nomor surat berikutnya
                        </h2>
                        <p className="text-body-sm text-muted-foreground">
                            Samakan penghitung dengan buku agenda surat sekolah.
                            Nomor tidak dapat dimundurkan di bawah nomor induk
                            terakhir yang sudah dipakai.
                        </p>
                    </div>

                    <div className="grid gap-2 rounded-lg border bg-card p-4 text-body-sm sm:grid-cols-3">
                        <div>
                            <p className="text-muted-foreground">
                                Tahun ajaran
                            </p>
                            <p className="text-label-md">
                                {counter.academicYear ?? 'Belum ditetapkan'}
                            </p>
                        </div>
                        <div>
                            <p className="text-muted-foreground">
                                Penghitung saat ini
                            </p>
                            <p className="text-label-md">
                                {counter.lastNumber}
                            </p>
                        </div>
                        <div>
                            <p className="text-muted-foreground">
                                Nomor induk terakhir dipakai
                            </p>
                            <p className="text-label-md">
                                {counter.lastUsedNumber}
                            </p>
                        </div>
                    </div>

                    <Form
                        {...letterCounter.form()}
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid max-w-xs gap-2">
                                    <Label htmlFor="next_number">
                                        Nomor berikutnya
                                    </Label>
                                    <Input
                                        id="next_number"
                                        name="next_number"
                                        type="number"
                                        min={1}
                                        defaultValue={
                                            Math.max(
                                                counter.lastNumber,
                                                counter.lastUsedNumber,
                                            ) + 1
                                        }
                                        required
                                    />
                                    <InputError message={errors.next_number} />
                                </div>

                                <Button
                                    type="submit"
                                    disabled={
                                        processing || !counter.academicYear
                                    }
                                >
                                    {processing && <Spinner />}
                                    Simpan nomor berikutnya
                                </Button>
                            </>
                        )}
                    </Form>
                </section>
            </div>
        </>
    );
}

Settings.layout = {
    breadcrumbs: [{ title: copy.nav.pengaturan, href: edit().url }],
};
