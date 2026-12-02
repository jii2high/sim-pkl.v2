import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { BulkResultItem } from '@/components/bulk-result';
import { BulkResult } from '@/components/bulk-result';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Textarea } from '@/components/ui/textarea';
import { approve, bulk, reject } from '@/routes/external/signer';
import type { SignerReportItem } from '@/types/external';

function SignerItem({
    item,
    selected,
    onToggle,
}: {
    item: SignerReportItem;
    selected: boolean;
    onToggle: () => void;
}) {
    const form = useForm<{ note: string }>({ note: '' });
    const canInline =
        typeof navigator !== 'undefined' && navigator.pdfViewerEnabled;

    return (
        <Card className="gap-3 py-4">
            <CardHeader className="gap-1 px-4">
                <CardTitle className="flex items-start gap-2 text-base">
                    <Checkbox
                        checked={selected}
                        onCheckedChange={onToggle}
                        aria-label={`Pilih ${item.student}`}
                    />
                    {item.student}
                </CardTitle>
                <p className="text-body-sm text-muted-foreground">
                    {item.company} · langkah {item.step_no} · v{item.version_no}
                </p>
            </CardHeader>
            <CardContent className="space-y-3 px-4">
                {item.latest_note !== null && (
                    <p className="rounded-md bg-error-container p-2 text-body-sm text-on-error-container">
                        Catatan terakhir: {item.latest_note}
                    </p>
                )}

                {item.preview_url !== null &&
                    (canInline ? (
                        <iframe
                            title={`Pratinjau laporan ${item.student}`}
                            src={item.preview_url}
                            className="h-80 w-full rounded-md border"
                        />
                    ) : (
                        <Button asChild variant="outline">
                            <a
                                href={item.preview_url}
                                target="_blank"
                                rel="noreferrer"
                            >
                                Buka PDF
                            </a>
                        </Button>
                    ))}

                <Button
                    type="button"
                    size="sm"
                    onClick={() => router.patch(approve.url(item.id))}
                >
                    Setujui laporan
                </Button>

                <div className="space-y-2 border-t pt-3">
                    <Textarea
                        value={form.data.note}
                        onChange={(event) =>
                            form.setData('note', event.target.value)
                        }
                        placeholder="Catatan penolakan (minimal 10 karakter)."
                    />
                    <InputError message={form.errors.note} />
                    <Button
                        type="button"
                        size="sm"
                        variant="destructive"
                        onClick={() => form.patch(reject.url(item.id))}
                        disabled={
                            form.processing || form.data.note.trim().length < 10
                        }
                    >
                        Tolak laporan
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

export default function PortalSigner({
    person,
    items,
}: {
    person: string;
    items: SignerReportItem[];
}) {
    const [selected, setSelected] = useState<number[]>([]);
    const [results, setResults] = useState<BulkResultItem[] | null>(null);

    useEffect(() => {
        return router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const rows = flash?.bulkResults as BulkResultItem[] | undefined;

            if (Array.isArray(rows)) {
                setResults(rows);
            }
        });
    }, []);

    const toggle = (id: number): void => {
        setSelected((current) =>
            current.includes(id)
                ? current.filter((value) => value !== id)
                : [...current, id],
        );
    };

    const submitBulk = (): void => {
        router.post(
            bulk.url(),
            { report_ids: selected },
            {
                preserveScroll: true,
                onSuccess: () => setSelected([]),
            },
        );
    };

    return (
        <>
            <Head title="Tanda tangan laporan" />

            <div className="space-y-4">
                <Heading
                    title={`Laporan untuk ${person}`}
                    description="Satu tautan memuat semua laporan yang menunggu tanda tangan Anda."
                />

                {items.map((item) => (
                    <SignerItem
                        key={item.id}
                        item={item}
                        selected={selected.includes(item.id)}
                        onToggle={() => toggle(item.id)}
                    />
                ))}

                {selected.length > 0 && (
                    <div className="flex items-center gap-3 rounded-md border p-3">
                        <p className="flex-1 text-body-md">
                            {selected.length} laporan dipilih.
                        </p>
                        <Button type="button" size="sm" onClick={submitBulk}>
                            Setujui terpilih
                        </Button>
                    </div>
                )}

                {results !== null && results.length > 0 && (
                    <BulkResult results={results} />
                )}
            </div>
        </>
    );
}
