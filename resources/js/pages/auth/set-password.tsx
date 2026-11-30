import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import PasswordStrength from '@/components/password-strength';
import { StatusBanner } from '@/components/status-banner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { resend, update } from '@/routes/activation';

type Props = {
    token: string;
    email: string;
    valid: boolean;
    passwordRules: string;
};

export default function SetPassword({
    token,
    email,
    valid,
    passwordRules,
}: Props) {
    const [password, setPassword] = useState('');

    if (!valid) {
        return (
            <>
                <Head title="Tautan kedaluwarsa" />
                <StatusBanner
                    tone="error"
                    title="Tautan sudah tidak berlaku"
                    description="Tautan atur password berlaku 24 jam dan hanya dapat dipakai satu kali. Minta tautan baru untuk melanjutkan."
                />
                <Form {...resend.form()} className="flex flex-col gap-4">
                    {({ processing }) => (
                        <>
                            <input type="hidden" name="email" value={email} />
                            <Button
                                type="submit"
                                className="w-full"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                Minta tautan baru
                            </Button>
                        </>
                    )}
                </Form>
            </>
        );
    }

    return (
        <>
            <Head title="Atur password" />

            <Form
                {...update.form()}
                transform={(data) => ({ ...data, token, email })}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-5">
                        <div className="grid gap-2">
                            <Label htmlFor="email">Email sekolah</Label>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                value={email}
                                readOnly
                            />
                            <InputError message={errors.token} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">Password</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                autoFocus
                                placeholder="Password"
                                passwordrules={passwordRules}
                                value={password}
                                onChange={(event) =>
                                    setPassword(event.target.value)
                                }
                            />
                            <p className="text-body-sm text-muted-foreground">
                                Minimal 10 karakter, huruf besar dan kecil,
                                serta angka.
                            </p>
                            <PasswordStrength value={password} />
                            <InputError message={errors.password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Ulangi password
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                placeholder="Ulangi password"
                                passwordrules={passwordRules}
                            />
                            <InputError
                                message={errors.password_confirmation}
                            />
                        </div>

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                            data-test="set-password-button"
                        >
                            {processing && <Spinner />}
                            Simpan password
                        </Button>
                    </div>
                )}
            </Form>
        </>
    );
}

SetPassword.layout = {
    title: 'Atur password',
    description: 'Buat password untuk mengaktifkan akun Anda.',
};
