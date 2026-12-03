import { Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/datetime';
import type { AuditLogRow, Paginated } from '@/types/audit';

/**
 * DESIGN -> Hubin, Laporan tab Audit Log (M8.4, TRD §19.2). Read-only table
 * with a query, action, and date filter; the route has no update or delete.
 */
export function AuditLogTab({
    logs,
    actions,
    filters,
}: {
    logs: Paginated<AuditLogRow>;
    actions: string[];
    filters: {
        q: string;
        action: string;
        from: string;
        to: string;
        actor_user_id: string;
    };
}) {
    const [term, setTerm] = useState(filters.q);
    const [action, setAction] = useState(filters.action);
    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);

    const submit = (event: FormEvent): void => {
        event.preventDefault();

        router.get(
            '/laporan/audit',
            {
                q: term.trim() || undefined,
                action: action || undefined,
                from: from || undefined,
                to: to || undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <div className="space-y-4">
            <form onSubmit={submit} className="flex flex-wrap items-end gap-2">
                <div className="grid gap-1">
                    <label htmlFor="audit-q" className="text-label-sm">
                        Cari aksi/subjek
                    </label>
                    <Input
                        id="audit-q"
                        value={term}
                        onChange={(event) => setTerm(event.target.value)}
                        placeholder="Minimal 2 karakter"
                    />
                </div>
                <div className="grid gap-1">
                    <label htmlFor="audit-action" className="text-label-sm">
                        Jenis aksi
                    </label>
                    <select
                        id="audit-action"
                        value={action}
                        onChange={(event) => setAction(event.target.value)}
                        className="min-h-touch rounded-md border bg-background px-3 py-2 text-body-sm"
                    >
                        <option value="">Semua</option>
                        {actions.map((item) => (
                            <option key={item} value={item}>
                                {item}
                            </option>
                        ))}
                    </select>
                </div>
                <div className="grid gap-1">
                    <label htmlFor="audit-from" className="text-label-sm">
                        Dari
                    </label>
                    <Input
                        id="audit-from"
                        type="date"
                        value={from}
                        onChange={(event) => setFrom(event.target.value)}
                    />
                </div>
                <div className="grid gap-1">
                    <label htmlFor="audit-to" className="text-label-sm">
                        Sampai
                    </label>
                    <Input
                        id="audit-to"
                        type="date"
                        value={to}
                        onChange={(event) => setTo(event.target.value)}
                    />
                </div>
                <Button type="submit" variant="outline">
                    <Search className="size-4" aria-hidden />
                    Terapkan
                </Button>
            </form>

            {logs.data.length === 0 ? (
                <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                    Tidak ada catatan audit pada filter ini.
                </p>
            ) : (
                <Card className="gap-0 overflow-x-auto py-0">
                    <table className="w-full text-body-sm">
                        <thead className="border-b text-left text-muted-foreground">
                            <tr>
                                <th className="p-3">Waktu</th>
                                <th className="p-3">Pelaku</th>
                                <th className="p-3">Aksi</th>
                                <th className="p-3">Subjek</th>
                                <th className="p-3">Alasan</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {logs.data.map((row) => (
                                <tr key={row.id}>
                                    <td className="p-3 whitespace-nowrap">
                                        {formatDate(row.created_at)}
                                    </td>
                                    <td className="p-3">
                                        {row.actor ?? 'Sistem'}
                                        {row.active_role && (
                                            <span className="block text-label-sm text-muted-foreground">
                                                {row.active_role}
                                            </span>
                                        )}
                                    </td>
                                    <td className="p-3">{row.action}</td>
                                    <td className="p-3">
                                        {row.subject_type}
                                        {row.subject_id
                                            ? ` #${row.subject_id}`
                                            : ''}
                                    </td>
                                    <td className="p-3">{row.reason ?? '-'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </Card>
            )}

            {logs.meta.last_page > 1 && (
                <nav
                    className="flex flex-wrap gap-1"
                    aria-label="Halaman audit"
                >
                    {logs.links.map((link, index) => {
                        const label = link.label
                            .replace('&laquo;', '«')
                            .replace('&raquo;', '»');

                        return link.url === null ? (
                            <span
                                key={`${link.label}-${index}`}
                                className="rounded-md border px-3 py-1.5 text-label-md text-muted-foreground opacity-50"
                            >
                                {label}
                            </span>
                        ) : (
                            <Link
                                key={`${link.label}-${index}`}
                                href={link.url}
                                preserveScroll
                                className={
                                    link.active
                                        ? 'rounded-md border border-primary bg-primary px-3 py-1.5 text-label-md text-primary-foreground'
                                        : 'rounded-md border px-3 py-1.5 text-label-md'
                                }
                            >
                                {label}
                            </Link>
                        );
                    })}
                </nav>
            )}
        </div>
    );
}
