import { router, useForm } from '@inertiajs/react';
import { Copy } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    issue as issueRoute,
    revoke as revokeRoute,
} from '@/routes/external-links';
import type {
    ExternalLink,
    ExternalLinkPerson,
    IssuedExternalLink,
} from '@/types/external';

function RevokeForm({ link }: { link: ExternalLink }) {
    const form = useForm<{ reason: string }>({ reason: '' });

    const submit = (): void => {
        form.post(revokeRoute.url(link.id), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <div className="flex flex-wrap items-end gap-2">
            <div className="min-w-40 flex-1">
                <Input
                    value={form.data.reason}
                    onChange={(event) =>
                        form.setData('reason', event.target.value)
                    }
                    placeholder="Alasan pencabutan"
                />
                <InputError message={form.errors.reason} />
            </div>
            <Button
                type="button"
                size="sm"
                variant="outline"
                onClick={submit}
                disabled={form.processing || form.data.reason.trim().length < 5}
            >
                Cabut
            </Button>
        </div>
    );
}

function PersonCard({ person }: { person: ExternalLinkPerson }) {
    const form = useForm<{ reason: string }>({ reason: '' });

    const submit = (): void => {
        form.post(issueRoute.url(person.id), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <Card className="gap-3 py-4">
            <CardHeader className="px-4">
                <CardTitle className="text-base">{person.name}</CardTitle>
                <p className="text-body-sm text-muted-foreground">
                    {person.email}
                    {person.organization ? ` · ${person.organization}` : ''}
                </p>
            </CardHeader>
            <CardContent className="space-y-3 px-4">
                {person.links.length === 0 ? (
                    <p className="text-body-sm text-muted-foreground">
                        Belum ada tautan aktif.
                    </p>
                ) : (
                    person.links.map((link) => (
                        <div
                            key={link.id}
                            className="space-y-2 rounded-md border p-3"
                        >
                            <p className="text-body-sm">
                                {link.purpose} · berlaku sampai{' '}
                                {link.expires_at.slice(0, 10)}
                            </p>
                            <RevokeForm link={link} />
                        </div>
                    ))
                )}

                <div className="space-y-2 border-t pt-3">
                    <Input
                        value={form.data.reason}
                        onChange={(event) =>
                            form.setData('reason', event.target.value)
                        }
                        placeholder="Alasan terbit/terbit ulang"
                    />
                    <InputError message={form.errors.reason} />
                    <Button
                        type="button"
                        size="sm"
                        onClick={submit}
                        disabled={
                            form.processing ||
                            form.data.reason.trim().length < 5
                        }
                    >
                        {person.links.length === 0
                            ? 'Terbitkan tautan'
                            : 'Terbit ulang tautan'}
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

export function LinkEksternalTab({ people }: { people: ExternalLinkPerson[] }) {
    const [issued, setIssued] = useState<IssuedExternalLink | null>(null);

    useEffect(() => {
        return router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const value = flash?.externalLink as IssuedExternalLink | undefined;

            if (value) {
                setIssued(value);
            }
        });
    }, []);

    const copy = (): void => {
        if (issued !== null) {
            void navigator.clipboard.writeText(issued.url);
        }
    };

    return (
        <div className="space-y-4">
            {issued !== null && (
                <Card className="gap-2 py-4">
                    <CardContent className="space-y-2 px-4">
                        <p className="text-body-sm font-medium">
                            Tautan untuk {issued.person}
                        </p>
                        <p className="text-body-sm break-all text-muted-foreground">
                            {issued.url}
                        </p>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={copy}
                        >
                            <Copy aria-hidden /> Salin tautan
                        </Button>
                    </CardContent>
                </Card>
            )}

            {people.length === 0 ? (
                <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                    Belum ada penanda tangan eksternal.
                </p>
            ) : (
                <div className="space-y-3">
                    {people.map((person) => (
                        <PersonCard key={person.id} person={person} />
                    ))}
                </div>
            )}
        </div>
    );
}
