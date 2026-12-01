import { router } from '@inertiajs/react';
import { useState } from 'react';
import { BulkActionBar } from '@/components/bulk-action-bar';
import { BulkResult, type BulkResultItem } from '@/components/bulk-result';
import { approveMany } from '@/routes/gate-ttd';

/**
 * DESIGN -> Gate TTD: checkbox per row plus "Setujui yang dipilih". The server
 * answers one outcome per item, shown in `BulkResult`.
 */
export function BulkApproveBar({
    selected,
    onClear,
    results,
    onResults,
}: {
    selected: number[];
    onClear: () => void;
    results: BulkResultItem[] | null;
    onResults: (results: BulkResultItem[] | null) => void;
}) {
    const [processing, setProcessing] = useState(false);

    const submit = (): void => {
        onResults(null);
        setProcessing(true);

        router.post(
            approveMany.url(),
            { application_ids: selected },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => onClear(),
            },
        );
    };

    return (
        <>
            <BulkActionBar
                count={selected.length}
                onClear={onClear}
                actions={[
                    {
                        label: processing
                            ? 'Memproses...'
                            : 'Setujui yang dipilih',
                        onClick: submit,
                    },
                ]}
            />

            {results && results.length > 0 && (
                <BulkResult results={results} className="border-t pt-4" />
            )}
        </>
    );
}
