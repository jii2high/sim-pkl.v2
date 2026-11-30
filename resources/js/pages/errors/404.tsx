import { Head } from '@inertiajs/react';
import { ErrorScreen } from '@/components/error-screen';

export default function Error404() {
    return (
        <>
            <Head title="Galat 404" />
            <ErrorScreen status={404} />
        </>
    );
}
