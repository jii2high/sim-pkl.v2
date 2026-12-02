import { Head } from '@inertiajs/react';
import { ShieldCheck, ShieldQuestion } from 'lucide-react';
import { StatusBadge } from '@/components/status-badge';
import { Card, CardContent } from '@/components/ui/card';
import { formatDate } from '@/lib/datetime';

type VerificationResult =
    | {
          found: true;
          number: string;
          status: string;
          issued_at: string;
      }
    | { found: false };

/**
 * Public QR target (DESIGN -> Publik, Verifikasi dokumen). Valid tokens show
 * exactly number, status, and issue date; an unknown token gets the same
 * neutral message as an invalid one, with no data (AC-17).
 */
export default function Verification({
    result,
}: {
    result: VerificationResult;
}) {
    return (
        <>
            <Head title="Verifikasi dokumen" />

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
                                        Dokumen sah
                                    </h1>
                                    <p className="text-body-sm text-muted-foreground">
                                        Surat ini terdaftar pada SIM PKL SMKN 1
                                        Kota Bekasi.
                                    </p>
                                </div>

                                <dl className="mx-auto grid max-w-sm gap-4 border-t pt-5 text-left">
                                    <div className="space-y-1">
                                        <dt className="text-label-sm text-muted-foreground">
                                            Nomor surat
                                        </dt>
                                        <dd className="text-body-md font-medium break-words">
                                            {result.number}
                                        </dd>
                                    </div>
                                    <div className="space-y-1">
                                        <dt className="text-label-sm text-muted-foreground">
                                            Status
                                        </dt>
                                        <dd>
                                            <StatusBadge
                                                status={result.status}
                                            />
                                        </dd>
                                    </div>
                                    <div className="space-y-1">
                                        <dt className="text-label-sm text-muted-foreground">
                                            Tanggal terbit
                                        </dt>
                                        <dd className="text-body-md">
                                            {formatDate(result.issued_at)}
                                        </dd>
                                    </div>
                                </dl>
                            </>
                        ) : (
                            <>
                                <ShieldQuestion
                                    className="mx-auto size-14 text-muted-foreground"
                                    aria-hidden
                                />
                                <div className="space-y-2">
                                    <h1 className="text-headline-lg">
                                        Dokumen tidak terverifikasi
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
