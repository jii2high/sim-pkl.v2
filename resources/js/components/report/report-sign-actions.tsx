import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';

/**
 * Per-report approve/reject for the internal TTD queues (BR-72, BR-26). An
 * approve asks for the password; a reject asks for a note of at least 10
 * characters.
 */
export function ReportSignActions({
    approveUrl,
    rejectUrl,
}: {
    approveUrl: string;
    rejectUrl: string;
}) {
    const [mode, setMode] = useState<'none' | 'approve' | 'reject'>('none');
    const form = useForm<{ current_password: string; note: string }>({
        current_password: '',
        note: '',
    });

    const approve = (): void => {
        form.patch(approveUrl, {
            preserveScroll: true,
            onSuccess: () => {
                setMode('none');
                form.reset();
            },
        });
    };

    const reject = (): void => {
        form.patch(rejectUrl, {
            preserveScroll: true,
            onSuccess: () => {
                setMode('none');
                form.reset();
            },
        });
    };

    if (mode === 'none') {
        return (
            <div className="flex flex-wrap gap-2">
                <Button
                    type="button"
                    size="sm"
                    onClick={() => setMode('approve')}
                >
                    Setujui
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    onClick={() => setMode('reject')}
                >
                    Tolak
                </Button>
            </div>
        );
    }

    if (mode === 'approve') {
        return (
            <div className="space-y-2 rounded-md border p-3">
                <p className="text-body-sm text-muted-foreground">
                    Konfirmasi tanda tangan dengan kata sandi akunmu.
                </p>
                <Input
                    type="password"
                    value={form.data.current_password}
                    onChange={(event) =>
                        form.setData('current_password', event.target.value)
                    }
                    placeholder="Kata sandi"
                />
                <InputError message={form.errors.current_password} />
                <div className="flex gap-2">
                    <Button
                        type="button"
                        size="sm"
                        onClick={approve}
                        disabled={
                            form.processing || form.data.current_password === ''
                        }
                    >
                        Setujui laporan
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        onClick={() => setMode('none')}
                    >
                        Batal
                    </Button>
                </div>
            </div>
        );
    }

    return (
        <div className="space-y-2 rounded-md border p-3">
            <Textarea
                value={form.data.note}
                onChange={(event) => form.setData('note', event.target.value)}
                placeholder="Catatan penolakan (minimal 10 karakter)."
            />
            <InputError message={form.errors.note} />
            <div className="flex gap-2">
                <Button
                    type="button"
                    size="sm"
                    variant="destructive"
                    onClick={reject}
                    disabled={
                        form.processing || form.data.note.trim().length < 10
                    }
                >
                    Tolak laporan
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    onClick={() => setMode('none')}
                >
                    Batal
                </Button>
            </div>
        </div>
    );
}
