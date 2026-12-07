import { Head, Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { copy } from '@/copy';
import type {
    AssessmentForm,
    MajorOption,
    YearOption,
} from '@/types/assessment';
import { FormEditor } from './form-editor-tab';

export default function AssessmentFormEdit({
    form,
    majors,
    years,
}: {
    form: AssessmentForm;
    majors: MajorOption[];
    years: YearOption[];
}) {
    return (
        <>
            <Head title={form.title} />

            <div className="space-y-4">
                <Button asChild variant="ghost" size="sm" className="-ml-2">
                    <Link href="/penilaian?tab=formulir">
                        <ChevronLeft aria-hidden /> Formulir penilaian
                    </Link>
                </Button>

                <FormEditor form={form} majors={majors} years={years} />
            </div>
        </>
    );
}

AssessmentFormEdit.layout = {
    breadcrumbs: [
        { title: copy.nav.penilaian, href: '/penilaian?tab=formulir' },
        { title: 'Formulir', href: '#' },
    ],
};
