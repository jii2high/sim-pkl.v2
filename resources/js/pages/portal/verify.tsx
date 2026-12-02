import { Head, router, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { request, verify } from '@/routes/external/otp';

/**
 * Link + OTP verification (TRD §8.2). "Kirim kode" emails a 6-digit code; the
 * code form verifies it and opens the portal session.
 */
export default function PortalVerify({ token }: { token: string }) {
    const form = useForm<{ code: string }>({ code: '' });

    return (
        <>
            <Head title="Verifikasi akses" />

            <div className="space-y-4">
                <Heading
                    title="Verifikasi akses portal"
                    description="Kirim kode ke email Anda, lalu masukkan enam digit kode tersebut."
                />

                <Card>
                    <CardContent className="space-y-5 p-6">
                        <Button
                            type="button"
                            variant="outline"
                            className="w-full"
                            onClick={() => router.post(request.url(token))}
                        >
                            Kirim kode OTP
                        </Button>

                        <form
                            className="space-y-2"
                            onSubmit={(event) => {
                                event.preventDefault();
                                form.post(verify.url(token), {
                                    preserveScroll: true,
                                });
                            }}
                        >
                            <label className="text-label-lg" htmlFor="otp-code">
                                Kode OTP
                            </label>
                            <Input
                                id="otp-code"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                maxLength={6}
                                value={form.data.code}
                                onChange={(event) =>
                                    form.setData('code', event.target.value)
                                }
                                placeholder="6 digit kode"
                            />
                            <InputError message={form.errors.code} />
                            <Button
                                type="submit"
                                className="w-full"
                                disabled={
                                    form.processing ||
                                    form.data.code.trim().length < 6
                                }
                            >
                                Verifikasi
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
