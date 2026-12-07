import { Form, Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import PasswordStrength from '@/components/password-strength';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { copy } from '@/copy';
import { useMotion, type AnimationPreference } from '@/hooks/use-motion';
import { edit, update } from '@/routes/profile';
import { destroyAll } from '@/routes/session';
import { update as updatePassword } from '@/routes/user-password';

type Props = {
    passwordRules: string;
};

export default function Profile({ passwordRules }: Props) {
    const { auth } = usePage().props;
    const { animation, updateAnimation } = useMotion();
    const [confirmingLogoutAll, setConfirmingLogoutAll] = useState(false);
    const [newPassword, setNewPassword] = useState('');

    return (
        <>
            <Head title={copy.actions.profil} />

            <div className="space-y-8">
                <Heading
                    title={copy.actions.profil}
                    description="Kelola data diri, password, dan perangkat yang masuk."
                />

                <section className="max-w-xl space-y-4">
                    <div className="space-y-1">
                        <h3 className="text-headline-sm">Data diri</h3>
                        <p className="text-body-sm text-muted-foreground">
                            Email sekolah tidak dapat diubah.
                        </p>
                    </div>

                    <Form
                        {...update.form()}
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Nama lengkap</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={auth.user?.name}
                                        required
                                        autoComplete="name"
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">Email sekolah</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        value={auth.user?.email ?? ''}
                                        readOnly
                                        disabled
                                    />
                                </div>

                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Simpan data diri
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <Separator />

                <section className="max-w-xl space-y-4">
                    <div className="space-y-1">
                        <h3 className="text-headline-sm">Ganti password</h3>
                        <p className="text-body-sm text-muted-foreground">
                            Perangkat lain akan keluar setelah password berubah.
                        </p>
                    </div>

                    <Form
                        {...updatePassword.form()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess={[
                            'current_password',
                            'password',
                            'password_confirmation',
                        ]}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="current_password">
                                        Password saat ini
                                    </Label>
                                    <PasswordInput
                                        id="current_password"
                                        name="current_password"
                                        autoComplete="current-password"
                                        placeholder="Password saat ini"
                                    />
                                    <InputError
                                        message={errors.current_password}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="password">
                                        Password baru
                                    </Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        autoComplete="new-password"
                                        placeholder="Password baru"
                                        passwordrules={passwordRules}
                                        value={newPassword}
                                        onChange={(event) =>
                                            setNewPassword(event.target.value)
                                        }
                                    />
                                    <p className="text-body-sm text-muted-foreground">
                                        Minimal 10 karakter, huruf besar dan
                                        kecil, serta angka.
                                    </p>
                                    <PasswordStrength value={newPassword} />
                                    <InputError message={errors.password} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="password_confirmation">
                                        Ulangi password baru
                                    </Label>
                                    <PasswordInput
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        autoComplete="new-password"
                                        placeholder="Ulangi password baru"
                                        passwordrules={passwordRules}
                                    />
                                    <InputError
                                        message={errors.password_confirmation}
                                    />
                                </div>

                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Simpan password
                                </Button>
                            </>
                        )}
                    </Form>
                </section>

                <Separator />

                <section className="max-w-xl space-y-4">
                    <div className="space-y-1">
                        <h3 className="text-headline-sm">Tampilan</h3>
                        <p className="text-body-sm text-muted-foreground">
                            Animasi antarmuka. “Ikut perangkat” menghormati
                            pengaturan sistem.
                        </p>
                    </div>

                    <ToggleGroup
                        type="single"
                        variant="outline"
                        value={animation}
                        onValueChange={(value) => {
                            if (value !== '') {
                                updateAnimation(value as AnimationPreference);
                            }
                        }}
                        className="justify-start"
                    >
                        <ToggleGroupItem value="system">
                            Ikut perangkat
                        </ToggleGroupItem>
                        <ToggleGroupItem value="on">Aktif</ToggleGroupItem>
                        <ToggleGroupItem value="off">Nonaktif</ToggleGroupItem>
                    </ToggleGroup>
                </section>

                <Separator />

                <section className="max-w-xl space-y-4">
                    <div className="space-y-1">
                        <h3 className="text-headline-sm">Perangkat</h3>
                        <p className="text-body-sm text-muted-foreground">
                            Keluar dari semua perangkat mengakhiri setiap sesi
                            yang masih aktif, termasuk perangkat ini.
                        </p>
                    </div>

                    <Dialog
                        open={confirmingLogoutAll}
                        onOpenChange={setConfirmingLogoutAll}
                    >
                        <DialogTrigger asChild>
                            <Button variant="destructive">
                                Keluar dari semua perangkat
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>
                                    Keluar dari semua perangkat?
                                </DialogTitle>
                                <DialogDescription>
                                    Semua sesi aktif akun Anda akan berakhir dan
                                    Anda perlu masuk kembali.
                                </DialogDescription>
                            </DialogHeader>
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button variant="outline">Batal</Button>
                                </DialogClose>
                                <Form
                                    {...destroyAll.form()}
                                    onSuccess={() =>
                                        setConfirmingLogoutAll(false)
                                    }
                                >
                                    {({ processing }) => (
                                        <Button
                                            type="submit"
                                            variant="destructive"
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            Keluar semua
                                        </Button>
                                    )}
                                </Form>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                </section>
            </div>
        </>
    );
}

Profile.layout = {
    breadcrumbs: [{ title: copy.actions.profil, href: edit().url }],
};
