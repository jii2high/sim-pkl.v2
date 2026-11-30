import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

/**
 * Summary before an irreversible action (DESIGN -> Panel ringkasan konfirmasi).
 * States the count, the list, and the consequence; digital signatures add a
 * password field (BR-72).
 */
export function ConfirmSummary({
    title,
    description,
    items = [],
    consequences,
    confirmLabel,
    cancelLabel = 'Batal',
    requirePassword = false,
    pending = false,
    onConfirm,
    onCancel,
    className,
}: {
    title: string;
    description?: string;
    items?: string[];
    consequences?: string;
    confirmLabel: string;
    cancelLabel?: string;
    requirePassword?: boolean;
    pending?: boolean;
    onConfirm: (password?: string) => void;
    onCancel?: () => void;
    className?: string;
}) {
    const [password, setPassword] = useState('');

    return (
        <section
            aria-labelledby="ringkasan-konfirmasi"
            className={cn(
                'space-y-4 rounded-lg border border-border bg-card p-4 text-card-foreground',
                className,
            )}
        >
            <div className="space-y-1">
                <h2
                    id="ringkasan-konfirmasi"
                    className="text-headline-sm text-balance"
                >
                    {title}
                </h2>
                {description && (
                    <p className="text-body-sm text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>

            {items.length > 0 && (
                <ul className="max-h-64 space-y-1 overflow-y-auto text-body-sm">
                    {items.map((entry, index) => (
                        <li
                            key={`${entry}-${index}`}
                            className="flex gap-2 border-b border-border py-1 last:border-0"
                        >
                            <span className="text-data-tabular text-muted-foreground">
                                {index + 1}.
                            </span>
                            <span className="min-w-0 flex-1">{entry}</span>
                        </li>
                    ))}
                </ul>
            )}

            {consequences && (
                <p className="rounded-md bg-warning-container p-3 text-body-sm text-on-warning-container">
                    {consequences}
                </p>
            )}

            {requirePassword && (
                <div className="space-y-1">
                    <label
                        htmlFor="konfirmasi-password"
                        className="text-label-md"
                    >
                        Konfirmasi password
                    </label>
                    <Input
                        id="konfirmasi-password"
                        type="password"
                        autoComplete="current-password"
                        value={password}
                        onChange={(event) => setPassword(event.target.value)}
                    />
                </div>
            )}

            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                {onCancel && (
                    <Button
                        type="button"
                        variant="outline"
                        onClick={onCancel}
                        disabled={pending}
                    >
                        {cancelLabel}
                    </Button>
                )}
                <Button
                    type="button"
                    variant="destructive"
                    onClick={() =>
                        onConfirm(requirePassword ? password : undefined)
                    }
                    disabled={pending || (requirePassword && !password)}
                >
                    {confirmLabel}
                </Button>
            </div>
        </section>
    );
}
