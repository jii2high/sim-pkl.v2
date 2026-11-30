import { Head, Link, Form, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { DataList, type DataColumn } from '@/components/data-list';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import {
    destroy as destroyFaq,
    store as storeFaq,
    update as updateFaq,
} from '@/routes/kelola-faq';
import type { FaqItem, Paginated } from '@/types/content';

function FaqDialog({ faq }: { faq?: FaqItem }) {
    const [open, setOpen] = useState(false);
    const action = faq ? updateFaq.form(faq.id) : storeFaq.form();

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                {faq ? (
                    <Button variant="ghost" size="sm">
                        <Pencil /> Ubah
                    </Button>
                ) : (
                    <Button>
                        <Plus /> Tambah FAQ
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent className="max-h-[85vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{faq ? 'Ubah FAQ' : 'Tambah FAQ'}</DialogTitle>
                    <DialogDescription>
                        Jawaban ditulis dalam Markdown. HTML mentah dibuang saat
                        ditampilkan ke publik.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={faq?.id ?? 'baru'}
                    {...action}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="faq-question">Pertanyaan</Label>
                                <Input
                                    id="faq-question"
                                    name="question"
                                    maxLength={500}
                                    defaultValue={faq?.question ?? ''}
                                    required
                                />
                                <InputError message={errors.question} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="faq-answer">Jawaban</Label>
                                <textarea
                                    id="faq-answer"
                                    name="answer"
                                    rows={6}
                                    defaultValue={faq?.answer ?? ''}
                                    required
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 font-mono text-body-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                />
                                <InputError message={errors.answer} />
                            </div>

                            {faq && (
                                <div className="grid gap-2">
                                    <Label>Pratinjau tersimpan</Label>
                                    <div
                                        className="prose-faq rounded-md border bg-muted/40 p-3 text-body-sm"
                                        dangerouslySetInnerHTML={{
                                            __html: faq.answerHtml,
                                        }}
                                    />
                                </div>
                            )}

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="faq-sort">Urutan</Label>
                                    <Input
                                        id="faq-sort"
                                        name="sort_order"
                                        type="number"
                                        min={0}
                                        max={65535}
                                        defaultValue={faq?.sort_order ?? 0}
                                    />
                                    <InputError message={errors.sort_order} />
                                </div>

                                <label className="flex min-h-touch items-center gap-3 self-end text-body-sm">
                                    <input
                                        type="hidden"
                                        name="is_published"
                                        value="0"
                                    />
                                    <Checkbox
                                        name="is_published"
                                        value="1"
                                        defaultChecked={
                                            faq?.is_published ?? false
                                        }
                                    />
                                    Terbitkan
                                </label>
                            </div>

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />} Simpan
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function DeleteButton({ faq }: { faq: FaqItem }) {
    const [processing, setProcessing] = useState(false);

    const remove = (): void => {
        if (!window.confirm(`Hapus FAQ “${faq.question}”?`)) {
            return;
        }

        router.delete(destroyFaq.url(faq.id), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <Button
            variant="ghost"
            size="sm"
            onClick={remove}
            disabled={processing}
        >
            {processing ? <Spinner /> : <Trash2 />} Hapus
        </Button>
    );
}

export default function FaqAdmin({ faqs }: { faqs: Paginated<FaqItem> }) {
    const columns: DataColumn<FaqItem>[] = [
        {
            key: 'question',
            label: 'Pertanyaan',
            render: (faq) => (
                <div className="space-y-0.5">
                    <p className="font-medium">{faq.question}</p>
                    <p className="line-clamp-1 text-body-sm text-muted-foreground">
                        {faq.answer}
                    </p>
                </div>
            ),
        },
        {
            key: 'order',
            label: 'Urutan',
            render: (faq) => (
                <span className="data-tabular">{faq.sort_order}</span>
            ),
        },
        {
            key: 'status',
            label: 'Status',
            render: (faq) => (
                <Badge variant={faq.is_published ? 'secondary' : 'outline'}>
                    {faq.is_published ? 'Terbit' : 'Draf'}
                </Badge>
            ),
        },
    ];

    return (
        <>
            <Head title="Kelola FAQ" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-headline-md">Kelola FAQ</h1>
                        <p className="text-body-sm text-muted-foreground">
                            Hanya FAQ terbit yang tampil di halaman publik{' '}
                            <Link href="/faq" className="underline">
                                /faq
                            </Link>
                            .
                        </p>
                    </div>
                    <FaqDialog />
                </div>

                <DataList
                    items={faqs.data}
                    columns={columns}
                    actions={(faq) => (
                        <>
                            <FaqDialog faq={faq} />
                            <DeleteButton faq={faq} />
                        </>
                    )}
                    empty="Belum ada FAQ. Tambahkan yang pertama."
                />

                {faqs.meta.last_page > 1 && (
                    <nav
                        aria-label="Halaman kelola FAQ"
                        className="flex flex-wrap items-center justify-center gap-1"
                    >
                        {faqs.meta.links.map((link) =>
                            link.url === null ? (
                                <span
                                    key={link.label}
                                    className="min-h-touch px-3 py-2 text-body-sm text-muted-foreground"
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ) : (
                                <Button
                                    key={link.label}
                                    asChild
                                    variant={
                                        link.active ? 'default' : 'outline'
                                    }
                                    size="sm"
                                >
                                    <Link
                                        href={link.url}
                                        preserveScroll
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                </Button>
                            ),
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

FaqAdmin.layout = {
    breadcrumbs: [{ title: copy.nav.faq, href: '/kelola-faq' }],
};
