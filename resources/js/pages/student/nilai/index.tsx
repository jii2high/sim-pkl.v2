import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { copy } from '@/copy';
import type { StudentGrade } from '@/types/grade';

export default function StudentGradeIndex({ grade, status }: StudentGrade) {
    return (
        <>
            <Head title={copy.nilai.title} />

            <div className="space-y-6">
                <Heading
                    title={copy.nilai.title}
                    description={copy.nilai.description}
                />

                {grade === null ? (
                    <p className="rounded-lg border border-dashed p-6 text-body-md text-muted-foreground">
                        {status}
                    </p>
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {copy.nilai.final}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <p className="text-[2.5rem] leading-none font-semibold">
                                {grade.final_score}
                            </p>
                            {grade.is_pass !== null && (
                                <Badge
                                    variant={
                                        grade.is_pass
                                            ? 'default'
                                            : 'destructive'
                                    }
                                >
                                    {grade.is_pass
                                        ? copy.nilai.pass
                                        : copy.nilai.fail}
                                </Badge>
                            )}

                            <ul className="space-y-1 text-body-sm">
                                {grade.components.map((component) => (
                                    <li
                                        key={component.label}
                                        className="flex justify-between border-b py-1 last:border-b-0"
                                    >
                                        <span>
                                            {component.label} (bobot{' '}
                                            {component.weight}%)
                                        </span>
                                        <span className="font-mono">
                                            {component.score}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

StudentGradeIndex.layout = {
    breadcrumbs: [{ title: copy.nilai.title, href: '/nilai' }],
};
