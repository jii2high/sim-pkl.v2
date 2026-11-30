import { Head } from '@inertiajs/react';
import { ErrorScreen } from '@/components/error-screen';

export default function Error403() {
    return (
        <>
            <Head title="Galat 403" />
            <ErrorScreen status={403} />
        </>
    );
}
