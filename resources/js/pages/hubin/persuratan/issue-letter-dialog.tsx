import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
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
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';

/**
 * BR-15 issue dialog: the next number is suggested, Hubin may override it, and
 * an explicit sisipan is only offered for a single group. A series gets its
 * a/b/c sisipan from the number of selected groups.
 */
export function IssueLetterDialog({
    groupIds,
    nextNumber,
    onClose,
}: {
    groupIds: number[];
    nextNumber: number;
    onClose: () => void;
}) {
    const series = groupIds.length > 1;
    const form = useForm({
        group_ids: groupIds,
        number: String(nextNumber),
        suffix: '',
    });

    const suffixes = groupIds
        .map((_, index) => String.fromCharCode(97 + index))
        .join(', ');

    const submit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        form.transform((data) => ({
            group_ids: data.group_ids,
            number: data.number === '' ? null : Number(data.number),
            suffix: series ? null : data.suffix.trim() || null,
        }));

        form.post(
            series
                ? '/persuratan/surat-pengantar/seri'
                : '/persuratan/surat-pengantar',
            {
                preserveScroll: true,
                onSuccess: () => {
                    form.reset();
                    onClose();
                },
            },
        );
    };

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) {
                    form.reset();
                    form.clearErrors();
                    onClose();
                }
            }}
        >
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>
                            {series
                                ? 'Terbitkan serangkaian surat'
                                : 'Terbitkan surat pengantar'}
                        </DialogTitle>
                        <DialogDescription>
                            {series
                                ? `${groupIds.length} kelompok memakai satu nomor induk dengan sisipan ${suffixes}.`
                                : 'Nomor berikutnya sudah diisi. Ubah hanya bila Tata Usaha memakai nomor lain.'}
                        </DialogDescription>
                    </DialogHeader>

                    <div className="grid gap-2">
                        <label htmlFor="surat-number" className="text-label-lg">
                            Nomor urut
                        </label>
                        <Input
                            id="surat-number"
                            type="number"
                            min={1}
                            value={form.data.number}
                            onChange={(event) =>
                                form.setData('number', event.target.value)
                            }
                            aria-invalid={form.errors.number !== undefined}
                        />
                        <InputError message={form.errors.number} />
                    </div>

                    {series ? (
                        <p className="rounded-md bg-neutral-container p-3 text-body-sm text-on-neutral-container">
                            Sisipan otomatis: {suffixes}
                        </p>
                    ) : (
                        <div className="grid gap-2">
                            <label
                                htmlFor="surat-suffix"
                                className="text-label-lg"
                            >
                                Sisipan (kosongkan bila tidak ada)
                            </label>
                            <Input
                                id="surat-suffix"
                                value={form.data.suffix}
                                onChange={(event) =>
                                    form.setData('suffix', event.target.value)
                                }
                                maxLength={3}
                                placeholder="mis. a atau 1"
                                aria-invalid={form.errors.suffix !== undefined}
                            />
                            <InputError message={form.errors.suffix} />
                        </div>
                    )}

                    <InputError message={form.errors.group_ids} />

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={onClose}
                            disabled={form.processing}
                        >
                            Batal
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner />}
                            {series
                                ? 'Terbitkan serangkaian'
                                : 'Terbitkan surat'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
