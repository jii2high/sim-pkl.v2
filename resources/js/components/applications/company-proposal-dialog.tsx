import { useForm } from '@inertiajs/react';
import { Building2, Plus } from 'lucide-react';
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
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/applications/proposals';

type ProposalPayload = {
    name: string;
    address: string;
    phone: string;
    email: string;
    contact_name: string;
    contact_phone: string;
};

const empty: ProposalPayload = {
    name: '',
    address: '',
    phone: '',
    email: '',
    contact_name: '',
    contact_phone: '',
};

/**
 * BR-101: propose a company that is not in the master data. Hubin verifies it
 * before it becomes a Company + CompanyPeriod.
 */
export function CompanyProposalDialog() {
    const [open, setOpen] = useState(false);
    const form = useForm<ProposalPayload>(empty);

    const submit = (): void => {
        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setOpen(false);
            },
        });
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (!next) {
                    form.reset();
                    form.clearErrors();
                }
            }}
        >
            <DialogTrigger asChild>
                <Button variant="outline">
                    <Plus aria-hidden /> Perusahaan baru
                </Button>
            </DialogTrigger>

            <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Ajukan perusahaan baru</DialogTitle>
                    <DialogDescription>
                        Isi data perusahaan yang belum ada di daftar. Hubin
                        memverifikasi usulan sebelum bisa dipakai untuk
                        pengajuan.
                    </DialogDescription>
                </DialogHeader>

                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit();
                    }}
                >
                    <div className="grid gap-1">
                        <Label htmlFor="proposal-name">Nama perusahaan</Label>
                        <Input
                            id="proposal-name"
                            value={form.data.name}
                            aria-invalid={Boolean(form.errors.name)}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                        <InputError message={form.errors.name} />
                    </div>

                    <div className="grid gap-1">
                        <Label htmlFor="proposal-address">Alamat</Label>
                        <Input
                            id="proposal-address"
                            value={form.data.address}
                            aria-invalid={Boolean(form.errors.address)}
                            onChange={(event) =>
                                form.setData('address', event.target.value)
                            }
                        />
                        <InputError message={form.errors.address} />
                    </div>

                    <div className="grid gap-2 sm:grid-cols-2">
                        <div className="grid gap-1">
                            <Label htmlFor="proposal-phone">Telepon</Label>
                            <Input
                                id="proposal-phone"
                                value={form.data.phone}
                                onChange={(event) =>
                                    form.setData('phone', event.target.value)
                                }
                            />
                            <InputError message={form.errors.phone} />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="proposal-email">Email</Label>
                            <Input
                                id="proposal-email"
                                type="email"
                                value={form.data.email}
                                onChange={(event) =>
                                    form.setData('email', event.target.value)
                                }
                            />
                            <InputError message={form.errors.email} />
                        </div>
                    </div>

                    <div className="grid gap-2 sm:grid-cols-2">
                        <div className="grid gap-1">
                            <Label htmlFor="proposal-contact">Nama CP</Label>
                            <Input
                                id="proposal-contact"
                                value={form.data.contact_name}
                                aria-invalid={Boolean(form.errors.contact_name)}
                                onChange={(event) =>
                                    form.setData(
                                        'contact_name',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={form.errors.contact_name} />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="proposal-contact-phone">
                                Kontak CP
                            </Label>
                            <Input
                                id="proposal-contact-phone"
                                value={form.data.contact_phone}
                                aria-invalid={Boolean(
                                    form.errors.contact_phone,
                                )}
                                onChange={(event) =>
                                    form.setData(
                                        'contact_phone',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError message={form.errors.contact_phone} />
                        </div>
                    </div>

                    <p className="flex items-start gap-2 text-body-sm text-muted-foreground">
                        <Building2
                            className="mt-0.5 size-4 shrink-0"
                            aria-hidden
                        />
                        Kontak CP disamarkan sampai pengajuan disetujui Kaprog.
                    </p>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => setOpen(false)}
                            disabled={form.processing}
                        >
                            Batal
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner />} Kirim usulan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
