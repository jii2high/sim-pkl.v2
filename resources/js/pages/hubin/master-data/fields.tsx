import type { ComponentProps } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { cn } from '@/lib/utils';

/**
 * Small form primitives shared by the M2.3 master-data tabs. Kept local to the
 * module so the 2.1 academic tab stays untouched.
 */
export const selectClass =
    'h-touch w-full rounded-md border border-input bg-transparent px-3 py-2 text-body-md shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]';

export function Select({ className, ...props }: ComponentProps<'select'>) {
    return <select className={cn(selectClass, className)} {...props} />;
}

export function ActiveField({ defaultChecked }: { defaultChecked: boolean }) {
    return (
        <label className="flex min-h-touch items-center gap-3 text-body-sm">
            <input type="hidden" name="is_active" value="0" />
            <Checkbox
                name="is_active"
                value="1"
                defaultChecked={defaultChecked}
            />
            Aktif
        </label>
    );
}
