import { Head, Link, useForm } from '@inertiajs/react';
import {
    CalendarClock,
    Download,
    FileCheck2,
    ImagePlus,
    Users,
} from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { copy } from '@/copy';
import { store as storeDocument } from '@/routes/visitation/document';
import type { SupervisorLetter, VisitationLetter } from '@/types/supervision';

function formatDate(value: string | null): string {
    if (value === null) {
        return '-';
    }

    return new Date(value).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function VisitationCard({ letter }: { letter: VisitationLetter }) {
    const form = useForm<{ image: File | null }>({ image: null });

    const submit = (): void => {
        form.post(storeDocument.url(letter.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <Card className="gap-2 py-3">
            <CardContent className="space-y-3 px-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="flex items-center gap-2 font-medium">
                        <FileCheck2
                            className="size-4 text-muted-foreground"
                            aria-hidden
                        />
                        {letter.number}
                    </p>
                    <StatusBadge status={letter.status} />
                </div>

                <p className="text-body-sm text-muted-foreground">
                    {letter.company?.name ?? '-'}
                </p>

                <p className="flex items-center gap-2 text-body-sm">
                    <CalendarClock
                        className="size-4 text-muted-foreground"
                        aria-hidden
                    />
                    {formatDate(letter.valid_from)} –{' '}
                    {formatDate(letter.valid_until)}
                    {letter.is_active && letter.remaining_days !== null && (
                        <span className="font-medium text-primary">
                            · sisa {letter.remaining_days} hari
                        </span>
                    )}
                </p>

                {!letter.is_active && (
                    <p className="text-body-sm text-warning">
                        {copy.visitasi.expired}
                    </p>
                )}

                <div className="flex flex-wrap items-center gap-2">
                    <Button asChild size="sm" variant="outline">
                        <a href={letter.download_url}>
                            <Download className="size-4" aria-hidden />
                            Unduh PDF
                        </a>
                    </Button>
                    {letter.documents.length > 0 && (
                        <span className="flex items-center gap-2 text-body-sm text-muted-foreground">
                            <Users className="size-3.5" aria-hidden />
                            {letter.documents.length} dokumentasi
                        </span>
                    )}
                </div>

                <div className="grid gap-2">
                    <label
                        className="flex items-center gap-2 text-label-lg"
                        htmlFor={`visit-doc-${letter.id}`}
                    >
                        <ImagePlus className="size-4" aria-hidden />
                        {copy.visitasi.upload}
                    </label>
                    <input
                        id={`visit-doc-${letter.id}`}
                        type="file"
                        accept=".jpg,.jpeg,.png"
                        disabled={!letter.is_active}
                        className="block w-full text-body-sm"
                        onChange={(event) =>
                            form.setData(
                                'image',
                                event.target.files?.[0] ?? null,
                            )
                        }
                    />
                    <InputError message={form.errors.image} />
                    <Button
                        type="button"
                        size="sm"
                        onClick={submit}
                        disabled={
                            !letter.is_active ||
                            form.processing ||
                            form.data.image === null
                        }
                    >
                        {form.processing && <Spinner />} {copy.visitasi.upload}
                    </Button>
                </div>

                {letter.documents.length > 0 && (
                    <ul className="space-y-1 text-body-sm">
                        {letter.documents.map((document) => (
                            <li key={document.id}>
                                <a
                                    className="text-primary underline"
                                    href={document.url}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    Dokumentasi {document.id}
                                </a>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

function LetterList({ letters }: { letters: SupervisorLetter[] }) {
    if (letters.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                Belum ada surat tugas pembimbing.
            </p>
        );
    }

    return (
        <div className="space-y-3">
            {letters.map((letter) => (
                <Card key={letter.id} className="gap-2 py-3">
                    <CardContent className="space-y-2 px-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <p className="flex items-center gap-2 font-medium">
                                <FileCheck2
                                    className="size-4 text-muted-foreground"
                                    aria-hidden
                                />
                                {letter.number}
                            </p>
                            <StatusBadge status={letter.status} />
                        </div>
                        <p className="text-body-sm text-muted-foreground">
                            {letter.company?.name ?? '-'} ·{' '}
                            {letter.members.length} siswa
                        </p>
                        <Button asChild size="sm" variant="outline">
                            <a href={letter.download_url}>
                                <Download className="size-4" aria-hidden />
                                Unduh PDF
                            </a>
                        </Button>
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}

export default function GuruSuratTugasIndex({
    tab = 'pembimbing',
    letters,
    visitations,
}: {
    tab?: string;
    letters: SupervisorLetter[];
    visitations: VisitationLetter[];
}) {
    return (
        <>
            <Head title={copy.nav.suratTugas} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.suratTugas}
                    description="Surat tugas pembimbing dan visitasi milikmu."
                />

                <Tabs value={tab}>
                    <TabsList variant="line" className="w-full justify-start">
                        <TabsTrigger value="pembimbing" asChild>
                            <Link
                                href="/surat-tugas?tab=pembimbing"
                                preserveScroll
                            >
                                Pembimbing
                            </Link>
                        </TabsTrigger>
                        <TabsTrigger value="visitasi" asChild>
                            <Link
                                href="/surat-tugas?tab=visitasi"
                                preserveScroll
                            >
                                {copy.visitasi.title}
                            </Link>
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="pembimbing" className="pt-4">
                        <LetterList letters={letters} />
                    </TabsContent>

                    <TabsContent value="visitasi" className="space-y-3 pt-4">
                        {visitations.length === 0 ? (
                            <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                                Belum ada surat tugas visitasi.
                            </p>
                        ) : (
                            visitations.map((letter) => (
                                <VisitationCard
                                    key={letter.id}
                                    letter={letter}
                                />
                            ))
                        )}
                    </TabsContent>
                </Tabs>
            </div>
        </>
    );
}

GuruSuratTugasIndex.layout = {
    breadcrumbs: [{ title: copy.nav.suratTugas, href: '/surat-tugas' }],
};
