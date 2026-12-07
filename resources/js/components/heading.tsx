export default function Heading({
    title,
    description,
    variant = 'default',
}: {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
}) {
    return (
        <header className={variant === 'small' ? '' : 'space-y-0.5'}>
            <h2
                className={
                    variant === 'small'
                        ? 'mb-0.5 text-base font-medium'
                        : 'text-headline-lg'
                }
            >
                {title}
            </h2>
            {description && (
                <p className="text-body-sm text-muted-foreground">
                    {description}
                </p>
            )}
        </header>
    );
}
