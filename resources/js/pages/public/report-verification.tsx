import { Head } from '@inertiajs/react';
import { ShieldCheck, ShieldQuestion } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import { formatDate } from '@/lib/datetime';
import type { ReportVerificationResult } from '@/types/report';

/**
 * Public QR target for the lembar pengesahan (BR-27, AC-30, AC-81). Shows the
 * version each signer signed; an unknown token gets the same neutral page with
 * no data.
 */
export default function ReportVerification({
    result,
}: {
    result: ReportVerificationResult;
}) {
    return (
        <>
            <Head title="Verifikasi laporan" />

            <div className="mx-auto flex w-full max-w-reading flex-1 items-center justify-center px-4 py-10">
                <Card className="w-full">
                    <CardContent className="space-y-5 p-8 text-center">
                        {result.found ? (
                            <>
                                <ShieldCheck
                                    className="mx-auto size-14 text-success"
                                    aria-hidden
                                />
                                <div className="space-y-1">
                                    <h1 className="text-headline-lg">
                                        Laporan sah
                                    </h1>
                                    <p className="text-body-sm text-muted-foreground">
                                        Laporan ini telah disahkan melalui 5-TTD
                                        pada SIM PKL SMKN 1 Kota Bekasi.
                                    </p>
                                </div>

                                <dl className="mx-auto grid max-w-sm gap-4 border-t pt-5 text-left">
                                    <div className="space-y-1">
                                        <dt className="text-label-sm text-muted-foreground">
                                            Nama
                                        </dt>
                                        <dd className="text-body-md font-medium">
                                            {result.student}
                                        </dd>
                                    </div>
                                    <div className="space-y-1">
                                        <dt className="text-label-sm text-muted-foreground">
                                            Perusahaan
                                        </dt>
                                        <dd className="text-body-md">
                                            {result.company}
                                        </dd>
                                    </div>
                                    <div className="space-y-1">
                                        <dt className="text-label-sm text-muted-foreground">
                                            Versi final
                                        </dt>
                                        <dd className="text-body-md">
                                            {result.final_version_no !== null
                                                ? `v${result.final_version_no}`
                                                : '-'}
                                        </dd>
                                    </div>
                                    <div className="space-y-1">
                                        <dt className="text-label-sm text-muted-foreground">
                                            Tanggal sah
                                        </dt>
                                        <dd className="text-body-md">
                                            {result.legit_at !== null
                                                ? formatDate(result.legit_at)
                                                : '-'}
                                        </dd>
                                    </div>
                                </dl>

                                <ul className="mx-auto max-w-sm space-y-2 border-t pt-5 text-left">
                                    {result.signatures.map((signature) => (
                                        <li
                                            key={signature.step_no}
                                            className="flex items-start justify-between gap-3 text-body-sm"
                                        >
                                            <span>
                                                <span className="block font-medium">
                                                    {signature.label}
                                                </span>
                                                <span className="text-muted-foreground">
                                                    {signature.name ?? '-'}
                                                </span>
                                            </span>
                                            <span className="text-muted-foreground">
                                                {signature.version_no !== null
                                                    ? `v${signature.version_no}`
                                                    : '-'}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </>
                        ) : (
                            <>
                                <ShieldQuestion
                                    className="mx-auto size-14 text-muted-foreground"
                                    aria-hidden
                                />
                                <div className="space-y-2">
                                    <h1 className="text-headline-lg">
                                        Laporan tidak terverifikasi
                                    </h1>
                                    <p className="mx-auto max-w-sm text-body-md text-muted-foreground">
                                        Kode verifikasi tidak dikenali. Periksa
                                        kembali tautan atau pindai ulang QR pada
                                        dokumen asli.
                                    </p>
                                </div>
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
