import { useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { fallback } from '@/routes/report';
import type { FallbackReport } from '@/types/external';

function FallbackCard({ report }: { report: FallbackReport }) {
    const form = useForm<{ reason: string; proof: File | null }>({
        reason: '',
        proof: null,
    });

    const submit = (): void => {
        form.post(fallback.url(report.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <Card className="gap-3 py-4">
            <CardHeader className="px-4">
                <CardTitle className="text-base">{report.student}</CardTitle>
                <p className="text-body-sm text-muted-foreground">
                    {report.company} · langkah {report.step_no} · v
                    {report.version_no}
                    {report.signer ? ` · ${report.signer}` : ''}
                </p>
            </CardHeader>
            <CardContent className="space-y-2 px-4">
                <Input
                    value={form.data.reason}
                    onChange={(event) =>
                        form.setData('reason', event.target.value)
                    }
                    placeholder="Alasan TTD basah (minimal 5 karakter)"
                />
                <InputError message={form.errors.reason} />

                <input
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    className="block w-full text-body-sm"
                    onChange={(event) =>
                        form.setData('proof', event.target.files?.[0] ?? null)
                    }
                />
                <InputError message={form.errors.proof} />

                <Button
                    type="button"
                    size="sm"
                    onClick={submit}
                    disabled={
                        form.processing ||
                        form.data.reason.trim().length < 5 ||
                        form.data.proof === null
                    }
                >
                    Tandai sah dengan TTD basah
                </Button>
            </CardContent>
        </Card>
    );
}

export function FallbackTtdTab({ reports }: { reports: FallbackReport[] }) {
    if (reports.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                Tidak ada langkah eksternal yang menunggu.
            </p>
        );
    }

    return (
        <div className="space-y-3">
            {reports.map((report) => (
                <FallbackCard key={report.id} report={report} />
            ))}
        </div>
    );
}
