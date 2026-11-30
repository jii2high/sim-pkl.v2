import { Head } from '@inertiajs/react';
import { ErrorScreen } from '@/components/error-screen';

export default function Error409() {
    return (
        <>
            <Head title="Galat 409" />
            <ErrorScreen status={409} />
        </>
    );
}
