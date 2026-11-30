import { Head } from '@inertiajs/react';
import { ErrorScreen } from '@/components/error-screen';

export default function Error500() {
    return (
        <>
            <Head title="Galat 500" />
            <ErrorScreen status={500} />
        </>
    );
}
