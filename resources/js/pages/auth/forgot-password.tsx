import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { email } from '@/routes/password';
import { login } from '@/routes';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <>
            <Head title="Lupa password" />

            {status && (
                <p
                    role="status"
                    className="text-center text-body-sm font-medium text-primary"
                >
                    {status}
                </p>
            )}

            <Form {...email.form()} className="flex flex-col gap-6">
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="email">Email sekolah</Label>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                required
                                autoFocus
                                autoComplete="email"
                                placeholder="nama@smkn1kotabekasi.sch.id"
                            />
                            <InputError message={errors.email} />
                        </div>

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                            data-test="email-password-reset-link-button"
                        >
                            {processing && <Spinner />}
                            Kirim tautan atur ulang
                        </Button>
                    </>
                )}
            </Form>

            <p className="text-center text-body-sm text-muted-foreground">
                Ingat password Anda?{' '}
                <TextLink href={login()} className="text-label-md">
                    Kembali ke halaman masuk
                </TextLink>
            </p>
        </>
    );
}

ForgotPassword.layout = {
    title: 'Lupa password',
    description: 'Masukkan email sekolah untuk menerima tautan atur ulang.',
};
