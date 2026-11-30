import { Form } from '@inertiajs/react';
import { BadgeCheck, Plus } from 'lucide-react';
import { useState } from 'react';
import { DataList, type DataColumn } from '@/components/data-list';
import InputError from '@/components/input-error';
import { ListSearch } from '@/components/list-search';
import { Badge } from '@/components/ui/badge';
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
import {
    store as storeSigner,
    verify as verifySigner,
} from '@/routes/master-data/signers';
import { Select } from './fields';
import type { Company } from './companies-tab';

export type SignerContact = {
    id: number;
    company_id: number;
    company_name: string;
    contact_role: string;
    starts_at: string;
    ended_at: string | null;
};

export type Signer = {
    id: number;
    full_name: string;
    organization: string | null;
    email: string;
    phone: string | null;
    email_verified_at: string | null;
    is_active: boolean;
    contacts: SignerContact[];
};

const roleLabels: Record<string, string> = {
    pembimbing_industri: 'Pembimbing Industri',
    kepala_industri: 'Kepala Industri',
};

function SignerDialog({ companies }: { companies: Company[] }) {
    const [open, setOpen] = useState(false);
    const active = companies.filter(
        (company) => company.merged_at === null && company.is_active,
    );

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button disabled={active.length === 0}>
                    <Plus /> Tambah signer
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Tambah signer industri</DialogTitle>
                    <DialogDescription>
                        Signer adalah orang, bukan bagian seperti HRD. Satu
                        orang aktif per peran per perusahaan. Email wajib dan
                        harus diverifikasi sebelum surat bisa ditandatangani.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...storeSigner.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="signer-company">
                                    Perusahaan
                                </Label>
                                <Select
                                    id="signer-company"
                                    name="company_id"
                                    required
                                >
                                    <option value="" disabled>
                                        Pilih perusahaan
                                    </option>
                                    {active.map((company) => (
                                        <option
                                            key={company.id}
                                            value={company.id}
                                        >
                                            {company.name}
                                        </option>
                                    ))}
                                </Select>
                                <InputError message={errors.company_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="signer-role">Peran</Label>
                                <Select
                                    id="signer-role"
                                    name="contact_role"
                                    defaultValue="pembimbing_industri"
                                    required
                                >
                                    <option value="pembimbing_industri">
                                        Pembimbing Industri
                                    </option>
                                    <option value="kepala_industri">
                                        Kepala Industri
                                    </option>
                                </Select>
                                <InputError message={errors.contact_role} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="signer-name">
                                    Nama lengkap
                                </Label>
                                <Input
                                    id="signer-name"
                                    name="full_name"
                                    maxLength={150}
                                    required
                                />
                                <InputError message={errors.full_name} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="signer-email">Email</Label>
                                    <Input
                                        id="signer-email"
                                        name="email"
                                        type="email"
                                        maxLength={254}
                                        required
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="signer-phone">
                                        Telepon
                                    </Label>
                                    <Input
                                        id="signer-phone"
                                        name="phone"
                                        maxLength={40}
                                    />
                                    <InputError message={errors.phone} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="signer-organization">
                                    Instansi (opsional)
                                </Label>
                                <Input
                                    id="signer-organization"
                                    name="organization"
                                    maxLength={180}
                                    placeholder="Mengikuti nama perusahaan bila kosong"
                                />
                                <InputError message={errors.organization} />
                            </div>

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />} Simpan signer
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export function SignersTab({
    signers,
    companies,
}: {
    signers: Signer[];
    companies: Company[];
}) {
    const [search, setSearch] = useState('');
    const query = search.trim().toLowerCase();

    const visible = signers.filter((signer) =>
        [
            signer.full_name,
            signer.email,
            signer.organization,
            ...signer.contacts.map(
                (contact) =>
                    `${contact.company_name} ${
                        roleLabels[contact.contact_role] ?? contact.contact_role
                    }`,
            ),
        ]
            .map((part) => (part ?? '').toLowerCase())
            .some((part) => part.includes(query)),
    );

    const columns: DataColumn<Signer>[] = [
        {
            key: 'name',
            label: 'Signer',
            render: (signer) => (
                <div className="space-y-0.5">
                    <p className="font-medium">{signer.full_name}</p>
                    <p className="text-body-sm text-muted-foreground">
                        {signer.organization ?? '—'}
                    </p>
                </div>
            ),
        },
        {
            key: 'company',
            label: 'Perusahaan & peran',
            render: (signer) => {
                const active = signer.contacts.filter(
                    (contact) => contact.ended_at === null,
                );

                if (active.length === 0) {
                    return <span className="text-muted-foreground">—</span>;
                }

                return (
                    <div className="space-y-1">
                        {active.map((contact) => (
                            <div key={contact.id} className="text-body-sm">
                                <p>{contact.company_name}</p>
                                <p className="text-muted-foreground">
                                    {roleLabels[contact.contact_role] ??
                                        contact.contact_role}
                                </p>
                            </div>
                        ))}
                    </div>
                );
            },
        },
        {
            key: 'email',
            label: 'Email',
            render: (signer) => (
                <div className="space-y-1">
                    <p className="break-all">{signer.email}</p>
                    {signer.email_verified_at === null ? (
                        <Badge variant="outline">Belum terverifikasi</Badge>
                    ) : (
                        <Badge variant="secondary">Terverifikasi</Badge>
                    )}
                </div>
            ),
        },
    ];

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="max-w-prose text-body-sm text-muted-foreground">
                    Penanda tangan pihak industri. Verifikasi email dilakukan
                    manual di tahap ini; alur otomatis menyusul.
                </p>
                <SignerDialog companies={companies} />
            </div>

            <ListSearch
                value={search}
                onValueChange={setSearch}
                placeholder="Cari nama, email, atau perusahaan signer"
            />

            <DataList
                items={visible}
                columns={columns}
                actions={(signer) =>
                    signer.email_verified_at === null && (
                        <Form
                            {...verifySigner.form(signer.id)}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    variant="outline"
                                    size="sm"
                                    disabled={processing}
                                >
                                    {processing ? <Spinner /> : <BadgeCheck />}{' '}
                                    Verifikasi
                                </Button>
                            )}
                        </Form>
                    )
                }
                empty="Belum ada signer yang cocok."
            />
        </div>
    );
}
