import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { ApplicationCard } from '@/components/applications/application-card';
import { CompanyPicker } from '@/components/applications/company-picker';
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
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { store } from '@/routes/applications';
import type { ApplicationListItem, CompanyOption } from '@/types/application';
import type { Paginated } from '@/types/content';

function ApplyDialog() {
    const [open, setOpen] = useState(false);
    const [company, setCompany] = useState<CompanyOption | null>(null);

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (!next) {
                    setCompany(null);
                }
            }}
        >
            <DialogTrigger asChild>
                <Button>
                    <Plus aria-hidden /> Ajukan PKL
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[85vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Ajukan PKL</DialogTitle>
                    <DialogDescription>
                        Pilih perusahaan tujuan. Pengajuan akan dikirim ke
                        Kaprog untuk diverifikasi, lalu ke wali kelas.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...store.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => {
                        setOpen(false);
                        setCompany(null);
                    }}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <p className="text-label-lg">Perusahaan</p>
                                <CompanyPicker
                                    value={company}
                                    onChange={setCompany}
                                />
                                <InputError
                                    message={errors.company_period_id}
                                />
                            </div>

                            <DialogFooter>
                                <Button
                                    type="submit"
                                    disabled={
                                        processing ||
                                        company?.company_period_id == null
                                    }
                                >
                                    {processing && <Spinner />} Kirim pengajuan
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export default function StudentApplicationsIndex({
    applications,
    canCreate,
}: {
    applications: Paginated<ApplicationListItem>;
    canCreate: boolean;
}) {
    return (
        <>
            <Head title={copy.nav.pengajuan} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-headline-md">
                            {copy.nav.pengajuan}
                        </h1>
                        <p className="text-body-sm text-muted-foreground">
                            Satu pengajuan aktif per tahun ajaran. Setelah
                            ditolak atau dibatalkan, kamu boleh mengajukan lagi.
                        </p>
                    </div>
                    {canCreate && <ApplyDialog />}
                </div>

                {!canCreate && (
                    <p className="rounded-lg border border-dashed p-4 text-body-sm text-muted-foreground">
                        Kamu sudah punya pengajuan aktif pada periode ini. Buka
                        kartunya untuk melihat status atau memperbaiki bila
                        ditolak.
                    </p>
                )}

                {applications.data.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Belum ada pengajuan. Mulai dengan memilih perusahaan
                        tempat PKL.
                    </p>
                ) : (
                    <div className="grid gap-3 md:grid-cols-2">
                        {applications.data.map((application) => (
                            <ApplicationCard
                                key={application.id}
                                application={application}
                            />
                        ))}
                    </div>
                )}

                {applications.meta.last_page > 1 && (
                    <nav
                        aria-label="Halaman pengajuan"
                        className="flex flex-wrap items-center justify-center gap-1"
                    >
                        {applications.meta.links.map((link) =>
                            link.url === null ? (
                                <span
                                    key={link.label}
                                    className="min-h-touch px-3 py-2 text-body-sm text-muted-foreground"
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ) : (
                                <Button
                                    key={link.label}
                                    asChild
                                    variant={
                                        link.active ? 'default' : 'outline'
                                    }
                                    size="sm"
                                >
                                    <Link
                                        href={link.url}
                                        preserveScroll
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                </Button>
                            ),
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

StudentApplicationsIndex.layout = {
    breadcrumbs: [{ title: copy.nav.pengajuan, href: '/pengajuan' }],
};
