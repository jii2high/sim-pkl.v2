import { Head } from '@inertiajs/react';
import { ErrorScreen } from '@/components/error-screen';

export default function Error503() {
    return (
        <>
            <Head title="Galat 503" />
            <ErrorScreen status={503} />
        </>
    );
}
