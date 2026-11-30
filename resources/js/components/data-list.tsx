import type { ReactNode } from 'react';
import {
    Item,
    ItemActions,
    ItemContent,
    ItemGroup,
    ItemTitle,
} from '@/components/ui/item';

export type DataColumn<T> = {
    key: string;
    label: string;
    render: (row: T) => ReactNode;
};

/**
 * One definition, two layouts (DESIGN -> Tabel ke kartu): a real table from
 * 768px and stacked cards on the phone. The first column is the card title.
 */
export function DataList<T extends { id: number }>({
    items,
    columns,
    actions,
    empty,
}: {
    items: T[];
    columns: DataColumn<T>[];
    actions?: (row: T) => ReactNode;
    empty: string;
}) {
    if (items.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                {empty}
            </p>
        );
    }

    return (
        <>
            <div className="hidden overflow-x-auto rounded-lg border bg-card md:block">
                <table className="w-full text-left">
                    <thead className="bg-muted/50">
                        <tr>
                            {columns.map((column) => (
                                <th
                                    key={column.key}
                                    scope="col"
                                    className="px-4 py-3 text-label-sm font-semibold whitespace-nowrap text-muted-foreground"
                                >
                                    {column.label}
                                </th>
                            ))}
                            {actions && (
                                <th
                                    scope="col"
                                    className="px-4 py-3 text-right text-label-sm font-semibold text-muted-foreground"
                                >
                                    Aksi
                                </th>
                            )}
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {items.map((row) => (
                            <tr key={row.id}>
                                {columns.map((column) => (
                                    <td
                                        key={column.key}
                                        className="px-4 py-3 align-middle text-body-sm"
                                    >
                                        {column.render(row)}
                                    </td>
                                ))}
                                {actions && (
                                    <td className="px-4 py-3 text-right align-middle whitespace-nowrap">
                                        {actions(row)}
                                    </td>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <ItemGroup className="gap-2 md:hidden">
                {items.map((row) => (
                    <Item key={row.id} variant="outline" size="sm">
                        <ItemContent>
                            <ItemTitle>{columns[0].render(row)}</ItemTitle>
                            <dl className="grid gap-1 text-body-sm">
                                {columns.slice(1).map((column) => (
                                    <div
                                        key={column.key}
                                        className="flex items-baseline justify-between gap-3"
                                    >
                                        <dt className="text-muted-foreground">
                                            {column.label}
                                        </dt>
                                        <dd className="text-right">
                                            {column.render(row)}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </ItemContent>
                        {actions && <ItemActions>{actions(row)}</ItemActions>}
                    </Item>
                ))}
            </ItemGroup>
        </>
    );
}
