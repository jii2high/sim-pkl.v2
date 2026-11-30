import { Form } from '@inertiajs/react';
import {
    Combine,
    FileSpreadsheet,
    Pencil,
    Plus,
    SlidersHorizontal,
} from 'lucide-react';
import { useState } from 'react';
import { Attachment } from '@/components/attachment';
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
    importMethod as importCompanies,
    merge as mergeCompanies,
    store as storeCompany,
    update as updateCompany,
} from '@/routes/master-data/companies';
import { set as setQuota } from '@/routes/master-data/quota';
import { ActiveField, Select } from './fields';
import type { YearOption } from './academic-tab';

export type CompanyPeriodInfo = {
    id: number;
    academic_year_id: number;
    academic_year: string;
    quota_override: number | null;
    effective_quota: number;
    is_active: boolean;
};

export type CompanyContactInfo = {
    id: number;
    contact_role: string;
    external_person_id: number;
    full_name: string;
    email: string;
    email_verified_at: string | null;
    starts_at: string;
    ended_at: string | null;
};

export type Company = {
    id: number;
    name: string;
    address: string | null;
    email: string | null;
    website: string | null;
    phone: string | null;
    contact_name: string | null;
    contact_phone: string | null;
    notes: string | null;
    is_active: boolean;
    merged_into_company_id: number | null;
    merged_at: string | null;
    periods_count: number;
    contacts_count: number;
    periods: CompanyPeriodInfo[];
    contacts: CompanyContactInfo[];
};

const roleLabels: Record<string, string> = {
    pembimbing_industri: 'Pembimbing Industri',
    kepala_industri: 'Kepala Industri',
};

function CompanyDialog({ company }: { company?: Company }) {
    const [open, setOpen] = useState(false);
    const action = company
        ? updateCompany.form(company.id)
        : storeCompany.form();

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                {company ? (
                    <Button variant="ghost" size="sm">
                        <Pencil /> Ubah
                    </Button>
                ) : (
                    <Button>
                        <Plus /> Tambah perusahaan
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent className="max-h-[85vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {company ? 'Ubah perusahaan' : 'Tambah perusahaan'}
                    </DialogTitle>
                    <DialogDescription>
                        Email, website, dan telepon dicek tanpa membedakan huruf
                        besar/kecil. Nama atau alamat yang mirip hanya memberi
                        peringatan, bukan menolak.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={company?.id ?? 'baru'}
                    {...action}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="company-name">Nama</Label>
                                <Input
                                    id="company-name"
                                    name="name"
                                    maxLength={180}
                                    defaultValue={company?.name ?? ''}
                                    required
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="company-address">Alamat</Label>
                                <textarea
                                    id="company-address"
                                    name="address"
                                    rows={2}
                                    defaultValue={company?.address ?? ''}
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-body-md shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                />
                                <InputError message={errors.address} />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="company-email">Email</Label>
                                    <Input
                                        id="company-email"
                                        name="email"
                                        type="email"
                                        maxLength={254}
                                        defaultValue={company?.email ?? ''}
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="company-phone">
                                        Telepon
                                    </Label>
                                    <Input
                                        id="company-phone"
                                        name="phone"
                                        maxLength={40}
                                        defaultValue={company?.phone ?? ''}
                                    />
                                    <InputError message={errors.phone} />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="company-website">
                                        Website
                                    </Label>
                                    <Input
                                        id="company-website"
                                        name="website"
                                        maxLength={255}
                                        defaultValue={company?.website ?? ''}
                                    />
                                    <InputError message={errors.website} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="company-contact">
                                        Nama kontak
                                    </Label>
                                    <Input
                                        id="company-contact"
                                        name="contact_name"
                                        maxLength={150}
                                        defaultValue={
                                            company?.contact_name ?? ''
                                        }
                                    />
                                    <InputError message={errors.contact_name} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="company-contact-phone">
                                    Telepon kontak
                                </Label>
                                <Input
                                    id="company-contact-phone"
                                    name="contact_phone"
                                    maxLength={40}
                                    defaultValue={company?.contact_phone ?? ''}
                                />
                                <InputError message={errors.contact_phone} />
                            </div>

                            <ActiveField
                                defaultChecked={company?.is_active ?? true}
                            />

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />} Simpan
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function QuotaDialog({
    company,
    years,
    currentYear,
}: {
    company: Company;
    years: YearOption[];
    currentYear: YearOption | undefined;
}) {
    const [open, setOpen] = useState(false);
    const [yearId, setYearId] = useState<number | ''>(
        currentYear?.id ?? years[0]?.id ?? '',
    );

    const period = company.periods.find(
        (item) => item.academic_year_id === yearId,
    );

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="ghost" size="sm">
                    <SlidersHorizontal /> Kuota
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Kuota {company.name}</DialogTitle>
                    <DialogDescription>
                        Kosongkan untuk memakai kuota default sekolah. Kuota
                        adalah batas lunak, bukan blokir.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={`${company.id}-${yearId}`}
                    {...setQuota.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <input
                                type="hidden"
                                name="company_id"
                                value={company.id}
                            />

                            <div className="grid gap-2">
                                <Label htmlFor={`quota-year-${company.id}`}>
                                    Tahun ajaran
                                </Label>
                                <Select
                                    id={`quota-year-${company.id}`}
                                    name="academic_year_id"
                                    value={yearId}
                                    onChange={(event) =>
                                        setYearId(
                                            event.target.value === ''
                                                ? ''
                                                : Number(event.target.value),
                                        )
                                    }
                                    required
                                >
                                    {years.map((year) => (
                                        <option key={year.id} value={year.id}>
                                            {year.name}
                                            {year.is_current
                                                ? ' (berjalan)'
                                                : ''}
                                        </option>
                                    ))}
                                </Select>
                                <InputError message={errors.academic_year_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor={`quota-value-${company.id}`}>
                                    Kuota
                                </Label>
                                <Input
                                    id={`quota-value-${company.id}`}
                                    name="quota_override"
                                    type="number"
                                    min={1}
                                    max={999}
                                    defaultValue={period?.quota_override ?? ''}
                                    placeholder="Default sekolah"
                                />
                                <p className="text-body-sm text-muted-foreground">
                                    {period
                                        ? `Berlaku sekarang: ${period.effective_quota}`
                                        : 'Belum ada pengaturan untuk tahun ini.'}
                                </p>
                                <InputError message={errors.quota_override} />
                            </div>

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />} Simpan kuota
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function MergeDialog({ companies }: { companies: Company[] }) {
    const [open, setOpen] = useState(false);
    const active = companies.filter(
        (company) => company.merged_at === null && company.is_active,
    );

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" disabled={active.length < 2}>
                    <Combine /> Gabung duplikat
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Gabung perusahaan duplikat</DialogTitle>
                    <DialogDescription>
                        Semua periode, lamaran, surat, kelompok pengantar,
                        tautan, dan kontak signer dipindahkan ke perusahaan
                        tujuan. Perusahaan sumber ditandai sudah digabung.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...mergeCompanies.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="merge-source">
                                    Perusahaan sumber (dihapus)
                                </Label>
                                <Select
                                    id="merge-source"
                                    name="source_company_id"
                                    required
                                >
                                    <option value="" disabled>
                                        Pilih perusahaan sumber
                                    </option>
                                    {active.map((company) => (
                                        <option
                                            key={company.id}
                                            value={company.id}
                                        >
                                            {company.name} —{' '}
                                            {company.periods_count} periode,{' '}
                                            {company.contacts_count} signer
                                        </option>
                                    ))}
                                </Select>
                                <InputError
                                    message={errors.source_company_id}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="merge-target">
                                    Perusahaan tujuan (dipakai)
                                </Label>
                                <Select
                                    id="merge-target"
                                    name="target_company_id"
                                    required
                                >
                                    <option value="" disabled>
                                        Pilih perusahaan tujuan
                                    </option>
                                    {active.map((company) => (
                                        <option
                                            key={company.id}
                                            value={company.id}
                                        >
                                            {company.name} —{' '}
                                            {company.periods_count} periode,{' '}
                                            {company.contacts_count} signer
                                        </option>
                                    ))}
                                </Select>
                                <InputError
                                    message={errors.target_company_id}
                                />
                            </div>

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />} Gabungkan
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function ImportDialog() {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline">
                    <FileSpreadsheet /> Impor
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Impor perusahaan</DialogTitle>
                    <DialogDescription>
                        Baris yang email/website/teleponnya sudah ada akan
                        memperbarui perusahaan itu. Baris yang cocok ke lebih
                        dari satu perusahaan dilaporkan agar digabung dulu.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...importCompanies.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                    resetOnSuccess
                >
                    {({ processing, errors }) => (
                        <>
                            <Attachment
                                label="Berkas Excel"
                                accept=".xlsx,.csv"
                                hint="Kolom: nama, alamat, email, website, telepon, kontak."
                            />
                            <InputError message={errors.file} />
                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />} Unggah
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export function CompaniesTab({
    companies,
    years,
}: {
    companies: Company[];
    years: YearOption[];
}) {
    const [search, setSearch] = useState('');
    const query = search.trim().toLowerCase();
    const currentYear = years.find((year) => year.is_current);

    const visible = companies.filter((company) =>
        [company.name, company.address, company.email, company.phone]
            .map((part) => (part ?? '').toLowerCase())
            .some((part) => part.includes(query)),
    );

    const columns: DataColumn<Company>[] = [
        {
            key: 'name',
            label: 'Perusahaan',
            render: (company) => (
                <div className="space-y-0.5">
                    <p className="font-medium">{company.name}</p>
                    <p className="text-body-sm text-muted-foreground">
                        {company.contact_name ?? '—'}
                    </p>
                </div>
            ),
        },
        {
            key: 'contact',
            label: 'Kontak',
            render: (company) => (
                <div className="space-y-0.5 text-body-sm">
                    <p>{company.email ?? '—'}</p>
                    <p className="data-tabular text-muted-foreground">
                        {company.phone ?? '—'}
                    </p>
                </div>
            ),
        },
        {
            key: 'quota',
            label: 'Kuota',
            render: (company) => {
                const period = currentYear
                    ? company.periods.find(
                          (item) => item.academic_year_id === currentYear.id,
                      )
                    : null;

                if (!currentYear) {
                    return <span className="text-muted-foreground">—</span>;
                }

                return (
                    <span className="data-tabular">
                        {period?.effective_quota ?? 'Default'}
                        {period?.quota_override !== null &&
                            period?.quota_override !== undefined && (
                                <span className="text-muted-foreground">
                                    {' '}
                                    *
                                </span>
                            )}
                    </span>
                );
            },
        },
        {
            key: 'signers',
            label: 'Signer',
            render: (company) => {
                const active = company.contacts.filter(
                    (contact) => contact.ended_at === null,
                );

                if (active.length === 0) {
                    return <span className="text-muted-foreground">—</span>;
                }

                return (
                    <div className="flex flex-wrap gap-1">
                        {active.map((contact) => (
                            <Badge key={contact.id} variant="outline">
                                {roleLabels[contact.contact_role] ??
                                    contact.contact_role}
                            </Badge>
                        ))}
                    </div>
                );
            },
        },
        {
            key: 'status',
            label: 'Status',
            render: (company) =>
                company.merged_at !== null ? (
                    <Badge variant="outline">Digabung</Badge>
                ) : (
                    <Badge
                        variant={company.is_active ? 'secondary' : 'outline'}
                    >
                        {company.is_active ? 'Aktif' : 'Nonaktif'}
                    </Badge>
                ),
        },
    ];

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="max-w-prose text-body-sm text-muted-foreground">
                    Data induk perusahaan mitra. Tanda * berarti kuota diatur
                    khusus untuk tahun berjalan.
                </p>
                <div className="flex flex-wrap gap-2">
                    <ImportDialog />
                    <MergeDialog companies={companies} />
                    <CompanyDialog />
                </div>
            </div>

            <ListSearch
                value={search}
                onValueChange={setSearch}
                placeholder="Cari nama, kontak, atau alamat perusahaan"
            />

            <DataList
                items={visible}
                columns={columns}
                actions={(company) =>
                    company.merged_at === null && (
                        <>
                            <QuotaDialog
                                company={company}
                                years={years}
                                currentYear={currentYear}
                            />
                            <CompanyDialog company={company} />
                        </>
                    )
                }
                empty="Belum ada perusahaan yang cocok."
            />
        </div>
    );
}
