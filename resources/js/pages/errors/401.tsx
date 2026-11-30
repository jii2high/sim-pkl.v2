import { Head } from '@inertiajs/react';
import { ErrorScreen } from '@/components/error-screen';

export default function Error401() {
    return (
        <>
            <Head title="Galat 401" />
            <ErrorScreen status={401} />
        </>
    );
}
