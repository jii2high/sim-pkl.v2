import { Search } from 'lucide-react';
import { useId } from 'react';
import { Input } from '@/components/ui/input';
import { copy } from '@/copy';
import { cn } from '@/lib/utils';

/**
 * Search box above every list (DESIGN -> Kotak cari daftar). Filtering is the
 * page's job; this only carries value and placeholder. Results must already be
 * narrowed to the role's scope by the server (AC-41, AC-59).
 */
export function ListSearch({
    value,
    onValueChange,
    placeholder = copy.actions.cari,
    className,
}: {
    value: string;
    onValueChange: (value: string) => void;
    placeholder?: string;
    className?: string;
}) {
    const id = useId();

    return (
        <div className={cn('w-full', className)}>
            <label htmlFor={id} className="sr-only">
                {placeholder}
            </label>
            <div className="relative">
                <Search
                    className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden
                />
                <Input
                    id={id}
                    type="search"
                    value={value}
                    onChange={(event) => onValueChange(event.target.value)}
                    placeholder={placeholder}
                    className="pl-9"
                />
            </div>
        </div>
    );
}
