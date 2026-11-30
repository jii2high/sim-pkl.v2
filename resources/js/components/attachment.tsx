import { Paperclip } from 'lucide-react';
import { useId } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

/**
 * File picker with the server's accept list as a hint (TRD §11.3). The real
 * extension, MIME, and size checks happen in FileValidator.
 */
export function Attachment({
    label,
    name = 'file',
    accept,
    hint,
    required = true,
    className,
}: {
    label: string;
    name?: string;
    accept?: string;
    hint?: string;
    required?: boolean;
    className?: string;
}) {
    const id = useId();

    return (
        <div className={cn('grid gap-2', className)}>
            <Label htmlFor={id} className="flex items-center gap-2">
                <Paperclip className="size-4" aria-hidden />
                {label}
            </Label>
            <Input
                id={id}
                type="file"
                name={name}
                accept={accept}
                required={required}
            />
            {hint && (
                <p className="text-body-sm text-muted-foreground">{hint}</p>
            )}
        </div>
    );
}
