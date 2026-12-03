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
import type { CompletionLetter } from '@/types/letter';

const MIN_LENGTH = 10;
const MAX_LENGTH = 500;

/**
 * M8.1-2 / BR-14: replacing a certificate needs a recorded reason; the old
 * letter becomes `digantikan` and the replacement gets a new number.
 */
export function ReissueCompletionDialog({
    letter,
    onClose,
}: {
    letter: CompletionLetter;
    onClose: () => void;
}) {
    const form = useForm({ reason: '' });
    const [touched, setTouched] = useState(false);

    const length = form.data.reason.trim().length;
    const tooShort = length < MIN_LENGTH;

    const submit = (): void => {
        setTouched(true);

        if (tooShort) {
            return;
        }

        form.post(`/persuratan/surat-keterangan/${letter.id}/terbit-ulang`, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setTouched(false);
                onClose();
            },
        });
    };

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) {
                    form.reset();
                    form.clearErrors();
                    setTouched(false);
                    onClose();
                }
            }}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Terbitkan ulang surat keterangan</DialogTitle>
                    <DialogDescription>
                        Surat {letter.number} menjadi “Digantikan”. Surat
                        pengganti memakai nomor baru untuk siswa yang sama.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <label
                        htmlFor="alasan-terbit-ulang"
                        className="text-label-lg"
                    >
                        Alasan penerbitan ulang
                    </label>
                    <Textarea
                        id="alasan-terbit-ulang"
                        value={form.data.reason}
                        onChange={(event) =>
                            form.setData('reason', event.target.value)
                        }
                        maxLength={MAX_LENGTH}
                        aria-invalid={
                            form.errors.reason !== undefined ||
                            (touched && tooShort)
                        }
                        placeholder="Minimal 10 karakter, misalnya nilai akhir direvisi."
                    />
                    <span
                        className={
                            tooShort
                                ? 'text-body-sm text-destructive'
                                : 'text-body-sm text-muted-foreground'
                        }
                    >
                        {length}/{MAX_LENGTH} karakter (minimal {MIN_LENGTH})
                    </span>
                    <InputError message={form.errors.reason} />
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={onClose}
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
                        {form.processing && <Spinner />} Terbitkan ulang
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
