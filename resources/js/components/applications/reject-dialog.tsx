import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';

const MIN_LENGTH = 10;
const MAX_LENGTH = 1000;

/**
 * BR-04 dialog: the note is mandatory, the counter is a hint only — the server
 * enforces the same minimum. Shared by Gate 1 and Gate 2 so both read alike.
 */
export function RejectDialog({
    open,
    onOpenChange,
    url,
    title = 'Tolak pengajuan',
    description = 'Catatan akan dibaca siswa. Jelaskan apa yang harus diperbaiki.',
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    url: string;
    title?: string;
    description?: string;
}) {
    const form = useForm({ note: '' });
    const [touched, setTouched] = useState(false);

    const length = form.data.note.trim().length;
    const tooShort = length < MIN_LENGTH;

    const submit = (): void => {
        setTouched(true);

        if (tooShort) {
            return;
        }

        form.patch(url, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setTouched(false);
                onOpenChange(false);
            },
        });
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next) {
                    form.reset();
                    form.clearErrors();
                    setTouched(false);
                }

                onOpenChange(next);
            }}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <label
                        htmlFor="catatan-penolakan"
                        className="text-label-lg"
                    >
                        Catatan penolakan
                    </label>
                    <Textarea
                        id="catatan-penolakan"
                        value={form.data.note}
                        onChange={(event) =>
                            form.setData('note', event.target.value)
                        }
                        maxLength={MAX_LENGTH}
                        aria-invalid={
                            form.errors.note !== undefined ||
                            (touched && tooShort)
                        }
                        placeholder="Minimal 10 karakter, misalnya alamat perusahaan belum lengkap."
                    />
                    <div className="flex items-center justify-between gap-2 text-body-sm">
                        <span
                            className={
                                tooShort
                                    ? 'text-destructive'
                                    : 'text-muted-foreground'
                            }
                        >
                            {length}/{MAX_LENGTH} karakter (minimal {MIN_LENGTH}
                            )
                        </span>
                    </div>
                    <InputError message={form.errors.note} />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => onOpenChange(false)}
                        disabled={form.processing}
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        onClick={submit}
                        disabled={form.processing || tooShort}
                    >
                        {form.processing && <Spinner />} Tolak pengajuan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
