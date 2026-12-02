import { Form, Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    Ban,
    Building2,
    Mail,
    MapPin,
    Phone,
    RotateCcw,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { ApplicationTimeline } from '@/components/applications/application-timeline';
import { CompanyPicker } from '@/components/applications/company-picker';
import { LetterActionsSlot } from '@/components/applications/letter-actions-slot';
import InputError from '@/components/input-error';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { relativeTime } from '@/lib/datetime';
import { cancel, index, revise, store } from '@/routes/applications';
import type { ApplicationDetail, CompanyOption } from '@/types/application';

function DraftForm({ application }: { application: ApplicationDetail }) {
    const [company, setCompany] = useState<CompanyOption | null>({
        id: application.company.id,
        name: application.company.name,
        address: application.company.address,
        company_period_id: application.company_period_id,
        remaining_quota: Math.max(
            0,
            application.quota.quota - application.quota.filled,
        ),
    });

    return (
        <Form
            {...store.form()}
            options={{ preserveScroll: true }}
            className="space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <p className="text-label-lg">Perusahaan tujuan</p>
                        <CompanyPicker value={company} onChange={setCompany} />
                        <InputError message={errors.company_period_id} />
                    </div>
                    <Button
                        type="submit"
                        disabled={
                            processing || company?.company_period_id == null
                        }
                    >
                        {processing && <Spinner />} Kirim pengajuan
                    </Button>
                </>
            )}
        </Form>
    );
}

export default function ApplicationShow({
    application,
}: {
    application: ApplicationDetail;
}) {
    const [processing, setProcessing] = useState<'cancel' | 'revise' | null>(
        null,
    );

    const contactsMasked =
        (application.company.contact_name ?? '').includes('*') ||
        (application.company.contact_phone ?? '').includes('*');

    const askRevise = (): void => {
        router.patch(
            revise.url(application.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing('revise'),
                onFinish: () => setProcessing(null),
            },
        );
    };

    const askCancel = (): void => {
        if (
            !window.confirm(
                'Batalkan pengajuan ini? Kamu bisa mengajukan lagi setelahnya.',
            )
        ) {
            return;
        }

        router.patch(
            cancel.url(application.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing('cancel'),
                onFinish: () => setProcessing(null),
            },
        );
    };

    return (
        <>
            <Head title="Detail pengajuan" />

            <div className="space-y-6">
                <div>
                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="mb-2 -ml-2"
                    >
                        <Link href={index.url()}>
                            <ArrowLeft aria-hidden /> Kembali
                        </Link>
                    </Button>
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h1 className="text-headline-md">
                                {application.company.name}
                            </h1>
                            <p className="text-body-sm text-muted-foreground">
                                {application.major.name} ·{' '}
                                {application.classroom.name} ·{' '}
                                {application.submitted_at
                                    ? `dikirim ${relativeTime(application.submitted_at)}`
                                    : 'belum dikirim'}
                            </p>
                        </div>
                        <StatusBadge status={application.status} />
                    </div>
                </div>

                {application.last_rejection_note && (
                    <div className="rounded-lg border border-destructive/40 bg-error-container p-4 text-on-error-container">
                        <p className="text-label-lg">Catatan penolakan</p>
                        <p className="text-body-sm whitespace-pre-line">
                            {application.last_rejection_note}
                        </p>
                    </div>
                )}

                <div className="grid gap-6 lg:grid-cols-[2fr_1fr]">
                    <Card className="gap-4 py-4">
                        <CardHeader className="px-4">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Building2
                                    className="size-4 text-muted-foreground"
                                    aria-hidden
                                />
                                Data perusahaan
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2 px-4 text-body-sm">
                            <p className="flex items-start gap-2">
                                <MapPin
                                    className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                    aria-hidden
                                />
                                {application.company.address ??
                                    'Alamat belum diisi'}
                            </p>
                            {application.company.phone && (
                                <p className="flex items-center gap-2">
                                    <Phone
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                    {application.company.phone}
                                </p>
                            )}
                            {application.company.email && (
                                <p className="flex items-center gap-2">
                                    <Mail
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                    {application.company.email}
                                </p>
                            )}
                            {(application.company.contact_name ||
                                application.company.contact_phone) && (
                                <div className="rounded-md bg-muted/50 p-3">
                                    <p className="text-label-sm text-muted-foreground">
                                        Kontak penanggung jawab
                                    </p>
                                    <p className="font-medium">
                                        {application.company.contact_name ??
                                            'Belum diisi'}
                                    </p>
                                    <p>{application.company.contact_phone}</p>
                                    {contactsMasked && (
                                        <p className="mt-1 text-body-sm text-muted-foreground">
                                            Kontak disamarkan sampai pengajuan
                                            disetujui Kaprog.
                                        </p>
                                    )}
                                </div>
                            )}
                            <p className="text-body-sm text-muted-foreground">
                                Kuota terisi {application.quota.filled} dari{' '}
                                {application.quota.quota}.
                            </p>
                        </CardContent>
                    </Card>

                    <Card className="gap-3 py-4">
                        <CardHeader className="px-4">
                            <CardTitle className="text-base">Aksi</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2 px-4">
                            {application.status === 'draft' && (
                                <DraftForm application={application} />
                            )}

                            {application.can.revise && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="w-full"
                                    onClick={askRevise}
                                    disabled={processing !== null}
                                >
                                    {processing === 'revise' ? (
                                        <Spinner />
                                    ) : (
                                        <RotateCcw aria-hidden />
                                    )}{' '}
                                    Perbaiki pengajuan
                                </Button>
                            )}

                            {application.can.cancel && (
                                <Button
                                    type="button"
                                    variant="destructive"
                                    className="w-full"
                                    onClick={askCancel}
                                    disabled={processing !== null}
                                >
                                    {processing === 'cancel' ? (
                                        <Spinner />
                                    ) : (
                                        <Ban aria-hidden />
                                    )}{' '}
                                    Batalkan pengajuan
                                </Button>
                            )}

                            {!application.can.revise &&
                                !application.can.cancel &&
                                application.status !== 'draft' && (
                                    <p className="text-body-sm text-muted-foreground">
                                        Tidak ada aksi siswa pada status ini.
                                    </p>
                                )}

                            {application.introduction_group && (
                                <div className="rounded-md border p-3 text-body-sm">
                                    <p className="flex items-center gap-2 font-medium">
                                        <Users
                                            className="size-4 text-muted-foreground"
                                            aria-hidden
                                        />
                                        Kelompok surat pengantar
                                    </p>
                                    <p className="text-muted-foreground">
                                        {
                                            application.introduction_group
                                                .member_count
                                        }{' '}
                                        siswa
                                        {application.introduction_group
                                            .letter_issued
                                            ? ' · surat sudah terbit'
                                            : ' · surat belum terbit'}
                                    </p>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <Card className="gap-3 py-4">
                    <CardHeader className="px-4">
                        <CardTitle className="text-base">Riwayat</CardTitle>
                    </CardHeader>
                    <CardContent className="px-4">
                        <ApplicationTimeline
                            histories={application.histories}
                        />
                    </CardContent>
                </Card>

                <LetterActionsSlot application={application} />
            </div>
        </>
    );
}

ApplicationShow.layout = {
    breadcrumbs: [
        { title: copy.nav.pengajuan, href: '/pengajuan' },
        { title: 'Detail', href: '/pengajuan' },
    ],
};
