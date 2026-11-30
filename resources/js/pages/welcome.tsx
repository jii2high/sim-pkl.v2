import { Head, Link } from '@inertiajs/react';
import { Building2, ClipboardCheck, GraduationCap } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { copy } from '@/copy';
import { login } from '@/routes';

const benefits = [
    {
        icon: GraduationCap,
        title: 'Untuk siswa',
        description:
            'Ajukan tempat PKL, unggah bimbingan, dan pantau status surat dalam satu tempat.',
    },
    {
        icon: ClipboardCheck,
        title: 'Untuk guru dan sekolah',
        description:
            'Verifikasi pengajuan, tanda tangan laporan, dan nilai sidang tanpa berkas yang berpindah-pindah.',
    },
    {
        icon: Building2,
        title: 'Untuk industri',
        description:
            'Nilai siswa magang lewat tautan aman, tanpa akun tambahan.',
    },
];

export default function Welcome() {
    return (
        <>
            <Head title="Selamat datang" />

            <section className="mx-auto max-w-reading py-8 text-center lg:py-16">
                <p className="text-label-md text-primary">{copy.appName}</p>
                <h1 className="mt-3 text-headline-display text-balance lg:text-[34px]">
                    Kelola PKL SMKN 1 Kota Bekasi dengan tenang.
                </h1>
                <p className="mx-auto mt-4 max-w-reading text-body-lg text-muted-foreground">
                    Satu tempat untuk pengajuan, surat, bimbingan, laporan, dan
                    nilai PKL.
                </p>
                <div className="mt-6 flex justify-center">
                    <Button size="lg" asChild>
                        <Link href={login()}>{copy.actions.masuk}</Link>
                    </Button>
                </div>
            </section>

            <section
                aria-label="Manfaat"
                className="grid gap-4 pb-8 md:grid-cols-3"
            >
                {benefits.map((benefit) => (
                    <article
                        key={benefit.title}
                        className="rounded-lg border border-border bg-card p-6 text-card-foreground"
                    >
                        <div className="flex size-11 items-center justify-center rounded-md bg-primary-container text-on-primary-container">
                            <benefit.icon className="size-5" aria-hidden />
                        </div>
                        <h2 className="mt-4 text-headline-sm">
                            {benefit.title}
                        </h2>
                        <p className="mt-2 text-body-sm text-muted-foreground">
                            {benefit.description}
                        </p>
                    </article>
                ))}
            </section>
        </>
    );
}
