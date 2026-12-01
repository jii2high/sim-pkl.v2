import { Check, ChevronsUpDown } from 'lucide-react';
import { useEffect, useState } from 'react';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { cn } from '@/lib/utils';
import type {
    CompanyOption,
    CompanySearchResponse,
    SimilarCompany,
} from '@/types/application';
import { SimilarCompanyDialog } from './similar-company-dialog';

const endpoint = '/pengajuan/perusahaan';

/**
 * Company search for the application form. The server returns the active
 * period id with each hit, so the submit payload never derives it. Contacts are
 * not part of this response (BR-08).
 */
export function CompanyPicker({
    value,
    onChange,
}: {
    value: CompanyOption | null;
    onChange: (company: CompanyOption | null) => void;
}) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [options, setOptions] = useState<CompanyOption[]>([]);
    const [similar, setSimilar] = useState<SimilarCompany[]>([]);
    const [similarOpen, setSimilarOpen] = useState(false);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setLoading(true);

            fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            })
                .then((response) =>
                    response.ok
                        ? (response.json() as Promise<CompanySearchResponse>)
                        : Promise.reject(new Error('search failed')),
                )
                .then((data) => {
                    setOptions(data.data);
                    setSimilar(data.similar);
                })
                .catch(() => undefined)
                .finally(() => setLoading(false));
        }, 250);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [query]);

    return (
        <div className="space-y-2">
            <Popover open={open} onOpenChange={setOpen}>
                <PopoverTrigger asChild>
                    <Button
                        type="button"
                        variant="outline"
                        role="combobox"
                        aria-expanded={open}
                        className="w-full justify-between font-normal"
                    >
                        <span className="truncate">
                            {value?.name ?? 'Cari perusahaan…'}
                        </span>
                        <ChevronsUpDown
                            className="size-4 shrink-0 opacity-50"
                            aria-hidden
                        />
                    </Button>
                </PopoverTrigger>
                <PopoverContent
                    align="start"
                    className="w-(--radix-popover-trigger-width) p-0"
                >
                    <Command shouldFilter={false}>
                        <CommandInput
                            value={query}
                            onValueChange={setQuery}
                            placeholder="Ketik nama perusahaan"
                        />
                        <CommandList>
                            <CommandEmpty>
                                {loading
                                    ? 'Mencari…'
                                    : 'Tidak ada perusahaan aktif pada periode ini.'}
                            </CommandEmpty>
                            <CommandGroup>
                                {options.map((option) => (
                                    <CommandItem
                                        key={option.id}
                                        value={String(option.id)}
                                        disabled={
                                            option.company_period_id === null
                                        }
                                        onSelect={() => {
                                            onChange(option);
                                            setOpen(false);
                                        }}
                                    >
                                        <Check
                                            className={cn(
                                                'size-4',
                                                value?.id === option.id
                                                    ? 'opacity-100'
                                                    : 'opacity-0',
                                            )}
                                            aria-hidden
                                        />
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">
                                                {option.name}
                                            </p>
                                            <p className="truncate text-xs text-muted-foreground">
                                                {option.address ??
                                                    'Alamat belum diisi'}{' '}
                                                · sisa kuota{' '}
                                                {option.remaining_quota}
                                            </p>
                                        </div>
                                    </CommandItem>
                                ))}
                            </CommandGroup>
                        </CommandList>
                    </Command>
                </PopoverContent>
            </Popover>

            {value && (
                <p className="text-body-sm text-muted-foreground">
                    Sisa kuota perusahaan: {value.remaining_quota}. Kuota adalah
                    batas lunak; penerimaan ditentukan Kaprog.
                </p>
            )}

            {similar.length > 0 && (
                <Button
                    type="button"
                    variant="link"
                    size="sm"
                    className="h-auto p-0"
                    onClick={() => setSimilarOpen(true)}
                >
                    Nama mirip ditemukan ({similar.length}) — periksa dulu
                </Button>
            )}

            <input
                type="hidden"
                name="company_period_id"
                value={value?.company_period_id ?? ''}
            />

            <SimilarCompanyDialog
                open={similarOpen}
                onOpenChange={setSimilarOpen}
                companies={similar}
                onPick={(company) => {
                    setQuery(company.name);
                    setSimilarOpen(false);
                    setOpen(true);
                }}
            />
        </div>
    );
}
