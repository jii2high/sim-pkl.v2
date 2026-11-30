import { Head } from '@inertiajs/react';
import { ErrorScreen } from '@/components/error-screen';

export default function Error429() {
    return (
        <>
            <Head title="Galat 429" />
            <ErrorScreen status={429} />
        </>
    );
}
