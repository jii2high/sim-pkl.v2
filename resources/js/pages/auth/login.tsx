import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    status?: string;
    email?: string;
};

export default function Login({ status, email }: Props) {
    return (
        <>
            <Head title="Masuk" />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-5">
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email sekolah</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    autoComplete="email"
                                    defaultValue={email}
                                    placeholder="nama@smkn1kotabekasi.sch.id"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center justify-between gap-2">
                                    <Label htmlFor="password">Password</Label>
                                    <TextLink
                                        href={request()}
                                        className="text-label-md"
                                    >
                                        Lupa password?
                                    </TextLink>
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    autoComplete="current-password"
                                    placeholder="Password"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <Button
                                type="submit"
                                className="w-full"
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                {copy.actions.masuk}
                            </Button>
                        </div>

                        {status && (
                            <p
                                role="status"
                                className="text-center text-body-sm font-medium text-primary"
                            >
                                {status}
                            </p>
                        )}
                    </>
                )}
            </Form>

            <p className="text-center text-body-sm text-muted-foreground">
                Akun dibuat oleh Hubin. Hubungi Hubin bila belum punya akses.
            </p>
        </>
    );
}

Login.layout = {
    title: 'Masuk',
    description: 'Gunakan email sekolah untuk masuk.',
};
