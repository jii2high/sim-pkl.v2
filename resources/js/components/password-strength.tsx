import { cn } from '@/lib/utils';

const levels = [
    { label: 'Lemah', className: 'bg-error' },
    { label: 'Sedang', className: 'bg-warning' },
    { label: 'Kuat', className: 'bg-success' },
] as const;

/**
 * Mirrors the server policy: 10+ characters with upper case, lower case, and a
 * digit. Shown as text plus a bar, never colour alone (DESIGN -> Aksesibilitas).
 */
export function scorePassword(value: string): number {
    if (value === '') {
        return 0;
    }

    const checks = [
        value.length >= 10,
        /[a-z]/.test(value) && /[A-Z]/.test(value),
        /\d/.test(value),
    ].filter(Boolean).length;

    return Math.max(1, checks);
}

export default function PasswordStrength({ value }: { value: string }) {
    const score = scorePassword(value);

    if (score === 0) {
        return null;
    }

    const level = levels[score - 1];

    return (
        <div className="space-y-1">
            <div className="flex gap-1" aria-hidden>
                {levels.map((_, index) => (
                    <span
                        key={index}
                        className={cn(
                            'h-1 flex-1 rounded-full',
                            index < score ? level.className : 'bg-muted',
                        )}
                    />
                ))}
            </div>
            <p
                className="text-body-sm text-muted-foreground"
                aria-live="polite"
            >
                Kekuatan password: {level.label}
            </p>
        </div>
    );
}
