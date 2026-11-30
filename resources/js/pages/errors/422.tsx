import { Head } from '@inertiajs/react';
import { ErrorScreen } from '@/components/error-screen';

export default function Error422() {
    return (
        <>
            <Head title="Galat 422" />
            <ErrorScreen status={422} />
        </>
    );
}
