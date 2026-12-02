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
import type { IssuedLetter } from '@/types/letter';

const MIN_LENGTH = 10;
const MAX_LENGTH = 500;

/**
 * BR-14 cancel/reissue: the reason is mandatory, and the server issues a new
 * number while the old letter becomes `digantikan`.
 */
export function CancelLetterDialog({
    letter,
    onClose,
}: {
    letter: IssuedLetter;
    onClose: () => void;
}) {
    const form = useForm({ reason: '' });
    const [touched, setTouched] = useState(false);

    const length = form.data.reason.trim().length;
    const tooShort = length < MIN_LENGTH;

    const submit = (): void => {
        setTouched(true);

        if (tooShort || letter.group_id === null) {
            return;
        }

        form.post(`/persuratan/surat-pengantar/${letter.group_id}/batalkan`, {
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
                    <DialogTitle>Batalkan dan terbitkan ulang</DialogTitle>
                    <DialogDescription>
                        Surat {letter.number} menjadi “Digantikan”. Surat
                        pengganti memakai nomor baru dan diterbitkan untuk
                        kelompok yang sama.
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <label
                        htmlFor="alasan-pembatalan"
                        className="text-label-lg"
                    >
                        Alasan pembatalan
                    </label>
                    <Textarea
                        id="alasan-pembatalan"
                        value={form.data.reason}
                        onChange={(event) =>
                            form.setData('reason', event.target.value)
                        }
                        maxLength={MAX_LENGTH}
                        aria-invalid={
                            form.errors.reason !== undefined ||
                            (touched && tooShort)
                        }
                        placeholder="Minimal 10 karakter, misalnya daftar siswa berubah."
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
                        {form.processing && <Spinner />} Batalkan &amp;
                        terbitkan ulang
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
