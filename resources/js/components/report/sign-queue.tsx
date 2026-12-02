import { router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { BulkResultItem } from '@/components/bulk-result';
import { BulkResult } from '@/components/bulk-result';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { ReportSignActions } from '@/components/report/report-sign-actions';
import type { ReportQueueItem } from '@/types/report';

/**
 * A signature queue (step 2 Kaprog or step 5 Kepala Sekolah): checkbox per
 * report, per-report approve/reject, and a bulk panel that shows the summary
 * count and asks for the password before signing (BR-72, AC-54).
 */
export function SignQueue({
    items,
    approveUrl,
    rejectUrl,
    bulkUrl,
    emptyText,
}: {
    items: ReportQueueItem[];
    approveUrl: (id: number) => string;
    rejectUrl: (id: number) => string;
    bulkUrl: string;
    emptyText: string;
}) {
    const [selected, setSelected] = useState<number[]>([]);
    const [results, setResults] = useState<BulkResultItem[] | null>(null);
    const form = useForm<{ report_ids: number[]; current_password: string }>({
        report_ids: [],
        current_password: '',
    });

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
        form.transform((data) => ({ ...data, report_ids: selected }));
        form.post(bulkUrl, {
            preserveScroll: true,
            onStart: () => setResults(null),
            onSuccess: () => {
                setSelected([]);
                form.reset();
            },
        });
    };

    if (items.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                {emptyText}
            </p>
        );
    }

    return (
        <div className="space-y-4">
            <div className="space-y-3">
                {items.map((item) => (
                    <Card key={item.id} className="gap-3 py-4">
                        <CardHeader className="gap-1 px-4">
                            <CardTitle className="flex items-start gap-2 text-base">
                                <Checkbox
                                    checked={selected.includes(item.id)}
                                    onCheckedChange={() => toggle(item.id)}
                                    aria-label={`Pilih ${item.student.name}`}
                                />
                                {item.student.name}
                            </CardTitle>
                            <p className="text-body-sm text-muted-foreground">
                                {item.student.nis} · {item.classroom} ·{' '}
                                {item.major} · {item.company}
                            </p>
                        </CardHeader>

                        <CardContent className="space-y-3 px-4">
                            <p className="text-body-sm text-muted-foreground">
                                Versi laporan:{' '}
                                {item.version_no !== null
                                    ? `v${item.version_no}`
                                    : '-'}
                            </p>

                            {item.latest_note !== null && (
                                <p className="rounded-md bg-error-container p-2 text-body-sm text-on-error-container">
                                    Catatan terakhir: {item.latest_note}
                                </p>
                            )}

                            <ReportSignActions
                                approveUrl={approveUrl(item.id)}
                                rejectUrl={rejectUrl(item.id)}
                            />
                        </CardContent>
                    </Card>
                ))}
            </div>

            {selected.length > 0 && (
                <Card className="gap-3 py-4">
                    <CardContent className="space-y-2 px-4">
                        <p className="text-body-md">
                            Ringkasan:{' '}
                            <strong>{selected.length} laporan</strong> akan
                            ditandatangani.
                        </p>
                        <Input
                            type="password"
                            value={form.data.current_password}
                            onChange={(event) =>
                                form.setData(
                                    'current_password',
                                    event.target.value,
                                )
                            }
                            placeholder="Kata sandi"
                        />
                        <InputError message={form.errors.current_password} />
                        <div className="flex gap-2">
                            <Button
                                type="button"
                                size="sm"
                                onClick={submitBulk}
                                disabled={
                                    form.processing ||
                                    form.data.current_password === ''
                                }
                            >
                                Konfirmasi tanda tangan
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                onClick={() => setSelected([])}
                            >
                                Bersihkan
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            )}

            {results !== null && results.length > 0 && (
                <BulkResult results={results} />
            )}
        </div>
    );
}
