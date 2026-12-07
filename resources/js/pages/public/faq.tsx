import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import { index as faqIndex } from '@/routes/faq';
import type { FaqItem, Paginated } from '@/types/content';

export default function Faq({
    faqs,
    filters,
}: {
    faqs: Paginated<FaqItem>;
    filters: { q: string };
}) {
    const [query, setQuery] = useState(filters.q);

    const submit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        router.get(
            faqIndex.url({ query: { q: query.trim() || undefined } }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="FAQ" />

            <div className="mx-auto max-w-reading space-y-8 py-6">
                <header className="space-y-3 text-center">
                    <h1 className="text-headline-display">Pertanyaan umum</h1>
                    <p className="text-body-lg text-muted-foreground">
                        Jawaban singkat seputar PKL di SMKN 1 Kota Bekasi.
                    </p>
                </header>

                <form onSubmit={submit} className="flex gap-2" role="search">
                    <div className="relative flex-1">
                        <Search
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden
                        />
                        <Input
                            type="search"
                            name="q"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder="Cari pertanyaan atau jawaban"
                            className="pl-9"
                            aria-label="Cari FAQ"
                        />
                    </div>
                    <Button type="submit" className="min-h-touch">
                        Cari
                    </Button>
                </form>

                {faqs.data.length === 0 ? (
                    <EmptyState className="p-8">
                        {filters.q === ''
                            ? 'Belum ada FAQ yang diterbitkan.'
                            : `Tidak ada FAQ yang cocok dengan “${filters.q}”.`}
                    </EmptyState>
                ) : (
                    <Accordion
                        type="single"
                        collapsible
                        className="rounded-xl border bg-card px-5"
                    >
                        {faqs.data.map((faq) => (
                            <AccordionItem key={faq.id} value={String(faq.id)}>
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
                )}

                <Pagination pagination={faqs} label="Halaman FAQ" />
            </div>
        </>
    );
}
