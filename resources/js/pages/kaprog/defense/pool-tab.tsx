import { CalendarPlus, Check, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { copy } from '@/copy';
import type { DefensePoolRow, ExaminerOption } from '@/types/defense';
import { DefenseFormDialog } from './defense-form';

function CheckItem({ label, ok }: { label: string; ok: boolean }) {
    return (
        <span className="inline-flex items-center gap-1 text-body-sm">
            {ok ? (
                <Check className="size-4 text-primary" aria-hidden />
            ) : (
                <X className="size-4 text-muted-foreground" aria-hidden />
            )}
            {label}
        </span>
    );
}

export function PoolTab({
    pool,
    examiners,
}: {
    pool: DefensePoolRow[];
    examiners: ExaminerOption[];
}) {
    if (pool.length === 0) {
        return (
            <p className="rounded-lg border border-dashed p-6 text-body-sm text-muted-foreground">
                {copy.defense.noPool}
            </p>
        );
    }

    return (
        <div className="grid gap-4">
            {pool.map((row) => (
                <Card key={row.application_id}>
                    <CardHeader className="gap-2">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <CardTitle className="text-base">
                                    {row.student}
                                </CardTitle>
                                <p className="text-body-sm text-muted-foreground">
                                    {row.classroom}
                                </p>
                            </div>
                            <DefenseFormDialog
                                applicationId={row.application_id}
                                examiners={examiners}
                                trigger={
                                    <Button
                                        type="button"
                                        disabled={!row.can_schedule}
                                    >
                                        <CalendarPlus aria-hidden />{' '}
                                        {copy.defense.schedule}
                                    </Button>
                                }
                            />
                        </div>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-4">
                        <CheckItem
                            label={copy.defense.reportLegit}
                            ok={row.report_legit}
                        />
                        <CheckItem
                            label={copy.defense.schemePublished}
                            ok={row.scheme_published}
                        />
                        <CheckItem
                            label={copy.defense.examinerAssigned}
                            ok={row.examiner_assigned}
                        />
                        <CheckItem
                            label={copy.defense.industryAssessed}
                            ok={row.industry_assessed}
                        />
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}
