import { Head } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { copy } from '@/copy';
import type { AssessmentForm } from '@/types/assessment';
import { FormPreview } from './form-preview';

export default function AssessmentFormPreview({
    form,
}: {
    form: AssessmentForm;
}) {
    return (
        <>
            <Head title={`Pratinjau ${form.title}`} />

            <div className="mx-auto max-w-reading space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2 print:hidden">
                    <div className="space-y-0.5">
                        <h1 className="text-headline-md">{form.title}</h1>
                        <p className="text-body-sm text-muted-foreground">
                            {form.major_name} ·{' '}
                            {form.academic_year_name ?? 'Semua periode'}
                        </p>
                    </div>
                    <Button type="button" onClick={() => window.print()}>
                        <Printer aria-hidden /> Cetak
                    </Button>
                </div>

                <Card>
                    <CardContent className="p-6">
                        <FormPreview
                            form={{
                                title: form.title,
                                major_name: form.major_name ?? '',
                                uses_time_allocation: form.uses_time_allocation,
                                has_attendance: form.has_attendance,
                                has_notes: form.has_notes,
                                sections: form.sections,
                            }}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AssessmentFormPreview.layout = {
    breadcrumbs: [
        { title: copy.nav.penilaian, href: '/penilaian?tab=formulir' },
        { title: 'Pratinjau', href: '#' },
    ],
};
