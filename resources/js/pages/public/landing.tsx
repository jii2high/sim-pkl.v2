import { Head, Link, usePage } from '@inertiajs/react';
import {
    Building2,
    ClipboardCheck,
    FileText,
    GraduationCap,
    MessagesSquare,
    Send,
    ShieldCheck,
} from 'lucide-react';
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion';
import { Button } from '@/components/ui/button';
import { copy } from '@/copy';
import { usePublicMotion } from '@/lib/public-motion';
import { beranda, login } from '@/routes';
import { index as faqIndex } from '@/routes/faq';
import type { FaqItem } from '@/types/content';

const flow = [
    {
        icon: FileText,
        title: 'Ajukan tempat',
        text: 'Siswa memilih perusahaan mitra dan mengirim pengajuan dari satu formulir.',
    },
    {
        icon: ShieldCheck,
        title: 'Diverifikasi sekolah',
        text: 'Wali kelas dan Kaprog memeriksa, Hubin menyiapkan surat pengantar.',
    },
    {
        icon: Building2,
        title: 'Mulai PKL',
        text: 'Surat dan tautan aman untuk industri terbit, bimbingan berjalan tercatat.',
    },
    {
        icon: ClipboardCheck,
        title: 'Laporan & nilai',
        text: 'Laporan ditandatangani, sidang dijadwalkan, nilai masuk ke rapor PKL.',
    },
];

const benefits = [
    {
        icon: GraduationCap,
        title: 'Untuk siswa',
        text: 'Ajukan tempat PKL, unggah bimbingan, dan pantau status surat tanpa bertanya bolak-balik.',
    },
    {
        icon: MessagesSquare,
        title: 'Untuk guru dan sekolah',
        text: 'Verifikasi pengajuan, tanda tangan laporan, dan nilai sidang dalam satu alur yang tercatat.',
    },
    {
        icon: Send,
        title: 'Untuk industri',
        text: 'Nilai siswa magang lewat tautan aman, tanpa membuat akun tambahan.',
    },
];

export default function Landing({ faqs }: { faqs: FaqItem[] }) {
    usePublicMotion();

    const signedIn = Boolean(usePage().props.auth?.user);

    return (
        <>
            <Head title="Prakerin tanpa berkas berpindah" />

            <div className="space-y-16 pb-8 lg:space-y-24">
                <section className="mx-auto max-w-reading py-8 text-center lg:py-16">
                    <p className="text-label-md text-primary">
                        {copy.appName} · {copy.schoolName}
                    </p>
                    <h1 className="mt-3 text-headline-display text-balance lg:text-[40px]">
                        Kelola PKL dengan tenang, dari pengajuan sampai nilai.
                    </h1>
                    <p className="mx-auto mt-4 max-w-reading text-body-lg text-muted-foreground">
                        Satu tempat untuk pengajuan, surat, bimbingan, laporan,
                        dan nilai PKL SMKN 1 Kota Bekasi.
                    </p>
                    <div className="mt-8 flex flex-wrap justify-center gap-3">
                        <Button asChild size="lg" className="min-h-touch">
                            <Link href={signedIn ? beranda() : login()}>
                                {signedIn ? 'Buka beranda' : copy.actions.masuk}
                            </Link>
                        </Button>
                        <Button
                            asChild
                            size="lg"
                            variant="outline"
                            className="min-h-touch"
                        >
                            <Link href={faqIndex()}>Baca FAQ</Link>
                        </Button>
                    </div>
                </section>

                <section className="space-y-6" data-motion>
                    <div className="max-w-reading">
                        <h2 className="text-headline-lg">Alur PKL</h2>
                        <p className="mt-1 text-body-md text-muted-foreground">
                            Empat langkah yang sama untuk setiap siswa, tercatat
                            dan bisa ditelusuri.
                        </p>
                    </div>

                    <ol className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        {flow.map((item, index) => (
                            <li
                                key={item.title}
                                data-motion
                                className="rounded-xl border bg-card p-5"
                            >
                                <div className="flex items-center gap-3">
                                    <span className="data-tabular text-label-sm text-muted-foreground">
                                        0{index + 1}
                                    </span>
                                    <item.icon
                                        className="size-5 text-primary"
                                        aria-hidden
                                    />
                                </div>
                                <h3 className="mt-4 font-medium">
                                    {item.title}
                                </h3>
                                <p className="mt-1 text-body-sm text-muted-foreground">
                                    {item.text}
                                </p>
                            </li>
                        ))}
                    </ol>
                </section>

                <section className="space-y-6" data-motion>
                    <div className="max-w-reading">
                        <h2 className="text-headline-lg">
                            Satu sistem, tiga peran
                        </h2>
                        <p className="mt-1 text-body-md text-muted-foreground">
                            Tiap peran melihat pekerjaannya sendiri tanpa
                            kehilangan jejak.
                        </p>
                    </div>

                    <div className="grid gap-4 md:grid-cols-3">
                        {benefits.map((item) => (
                            <article
                                key={item.title}
                                data-motion
                                className="rounded-xl border bg-card p-5"
                            >
                                <item.icon
                                    className="size-6 text-primary"
                                    aria-hidden
                                />
                                <h3 className="mt-4 font-medium">
                                    {item.title}
                                </h3>
                                <p className="mt-1 text-body-sm text-muted-foreground">
                                    {item.text}
                                </p>
                            </article>
                        ))}
                    </div>
                </section>

                {faqs.length > 0 && (
                    <section className="space-y-4" data-motion>
                        <div className="flex flex-wrap items-end justify-between gap-3">
                            <div className="max-w-reading">
                                <h2 className="text-headline-lg">
                                    Pertanyaan yang sering muncul
                                </h2>
                                <p className="mt-1 text-body-md text-muted-foreground">
                                    Belum terjawab? Hubin siap membantu.
                                </p>
                            </div>
                            <Button asChild variant="outline">
                                <Link href={faqIndex()}>Semua FAQ</Link>
                            </Button>
                        </div>

                        <Accordion
                            type="single"
                            collapsible
                            className="rounded-xl border bg-card px-5"
                        >
                            {faqs.map((faq) => (
                                <AccordionItem
                                    key={faq.id}
                                    value={String(faq.id)}
                                >
                                    <AccordionTrigger className="text-body-md">
                                        {faq.question}
                                    </AccordionTrigger>
                                    <AccordionContent>
                                        <div
                                            className="prose-faq text-body-sm text-muted-foreground"
                                            dangerouslySetInnerHTML={{
                                                __html: faq.answerHtml,
                                            }}
                                        />
                                    </AccordionContent>
                                </AccordionItem>
                            ))}
                        </Accordion>
                    </section>
                )}

                <section
                    className="rounded-xl border bg-muted/40 p-6 text-center"
                    data-motion
                >
                    <h2 className="text-headline-md">Butuh bantuan?</h2>
                    <p className="mx-auto mt-2 max-w-reading text-body-md text-muted-foreground">
                        {copy.shell.footerContact}
                    </p>
                    <Button asChild className="mt-4 min-h-touch">
                        <Link href={faqIndex()}>Lihat FAQ</Link>
                    </Button>
                </section>
            </div>
        </>
    );
}
