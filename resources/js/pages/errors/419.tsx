import { Head } from '@inertiajs/react';
import { ErrorScreen } from '@/components/error-screen';

export default function Error419() {
    return (
        <>
            <Head title="Galat 419" />
            <ErrorScreen status={419} />
        </>
    );
}
