import { Head, router } from '@inertiajs/react';
import { Building2, Link as LinkIcon, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { link } from '@/routes/industry-assessment';
import type { IndustryAssessmentGroup } from '@/types/assessment';

function formatDate(value: string | null): string {
    if (value === null) {
        return '—';
    }

    return new Date(value).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function GroupCard({ group }: { group: IndustryAssessmentGroup }) {
    const [processing, setProcessing] = useState(false);

    const disabledReason = !group.has_form
        ? copy.penilaian.industry.noForm
        : !group.signer_verified
          ? copy.penilaian.industry.notVerified
          : null;

    const canIssue =
        group.has_form && group.signer_verified && group.window_open;

    const issue = (): void => {
        setProcessing(true);
        router.post(
            link.url({
                companyPeriod: group.company_period_id,
                major: group.major_id,
            }),
            {},
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <Card>
            <CardHeader className="gap-2">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <CardTitle className="flex items-center gap-2">
                            <Building2 aria-hidden />
                            {group.company_name}
                        </CardTitle>
                        <p className="mt-1 text-body-sm text-muted-foreground">
                            {group.major_name}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge variant="secondary">
                            {group.assessed_count}/{group.student_count}{' '}
                            {copy.penilaian.industry.assessed}
                        </Badge>
                        {group.has_active_link && (
                            <Badge variant="outline">
                                <LinkIcon aria-hidden />{' '}
                                {copy.penilaian.industry.activeLink}{' '}
                                {formatDate(group.link_expires_at)}
                            </Badge>
                        )}
                    </div>
                </div>
            </CardHeader>

            <CardContent className="space-y-3">
                <div className="grid gap-2 text-body-sm sm:grid-cols-2">
                    <p>
                        <span className="text-muted-foreground">
                            Jendela mulai:{' '}
                        </span>
                        {formatDate(group.window_start)}
                    </p>
                    <p>
                        <span className="text-muted-foreground">
                            Formulir:{' '}
                        </span>
                        {group.form_title ?? '—'}
                    </p>
                </div>

                {disabledReason !== null && (
                    <p className="rounded-md border border-dashed p-3 text-body-sm text-muted-foreground">
                        {disabledReason}
                    </p>
                )}

                {!group.window_open &&
                    group.has_form &&
                    group.signer_verified && (
                        <p className="text-body-sm text-muted-foreground">
                            {copy.penilaian.industry.windowClosed}{' '}
                            {formatDate(group.window_start)}
                        </p>
                    )}

                <div className="flex justify-end">
                    <Button
                        type="button"
                        disabled={!canIssue || processing}
                        onClick={issue}
                    >
                        {processing ? (
                            <Spinner />
                        ) : group.has_active_link ? (
                            <RefreshCw aria-hidden />
                        ) : (
                            <LinkIcon aria-hidden />
                        )}
                        {group.has_active_link
                            ? copy.penilaian.industry.reissueLink
                            : copy.penilaian.industry.createLink}
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

export default function GuruAssessmentIndex({
    groups,
}: {
    groups: IndustryAssessmentGroup[];
}) {
    return (
        <>
            <Head title={copy.penilaian.industry.title} />

            <div className="space-y-6">
                <Heading
                    title={copy.penilaian.industry.title}
                    description={copy.penilaian.industry.description}
                />

                {groups.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-6 text-body-sm text-muted-foreground">
                        {copy.penilaian.industry.empty}{' '}
                        {copy.penilaian.industry.emptyHint}
                    </p>
                ) : (
                    <div className="grid gap-4">
                        {groups.map((group) => (
                            <GroupCard
                                key={`${group.company_period_id}-${group.major_id}`}
                                group={group}
                            />
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

GuruAssessmentIndex.layout = {
    breadcrumbs: [{ title: copy.penilaian.industry.title, href: '/penilaian' }],
};
