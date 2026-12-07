import { Head } from '@inertiajs/react';
import { NextStepCard } from '@/components/dashboard/next-step-card';
import { NoticeList } from '@/components/dashboard/notice-list';
import { StageStepper } from '@/components/dashboard/stage-stepper';
import Heading from '@/components/heading';
import { Card, CardContent } from '@/components/ui/card';
import { copy } from '@/copy';
import type { DashboardProps } from '@/types/dashboard';

export default function SiswaDashboard({
    nextStep,
    flow,
    notices,
    supervisor,
    company,
    hubinContact,
}: DashboardProps) {
    return (
        <>
            <Head title={copy.nav.beranda} />
            <div className="space-y-6">
                <Heading
                    title={copy.nav.beranda}
                    description="Ringkasan langkah PKL-mu."
                />

                {nextStep && <NextStepCard step={nextStep} />}

                <NoticeList notices={notices} />

                {flow && (
                    <section className="space-y-2">
                        <h2 className="text-headline-sm">Posisi dalam alur</h2>
                        <StageStepper flow={flow} />
                    </section>
                )}

                {(supervisor || company) && (
                    <div className="grid gap-3 sm:grid-cols-2">
                        <Card className="gap-0 py-0">
                            <CardContent className="space-y-0.5 p-4">
                                <p className="text-label-sm text-muted-foreground">
                                    Guru pembimbing
                                </p>
                                <p className="font-medium">
                                    {supervisor?.name ?? 'Belum ditetapkan'}
                                </p>
                            </CardContent>
                        </Card>
                        <Card className="gap-0 py-0">
                            <CardContent className="space-y-0.5 p-4">
                                <p className="text-label-sm text-muted-foreground">
                                    Perusahaan
                                </p>
                                <p className="font-medium">
                                    {company?.name ?? 'Belum ditetapkan'}
                                </p>
                            </CardContent>
                        </Card>
                    </div>
                )}

                <p className="text-body-sm text-muted-foreground">
                    {hubinContact}
                </p>
            </div>
        </>
    );
}

SiswaDashboard.layout = {
    breadcrumbs: [{ title: copy.nav.beranda, href: '/beranda' }],
};
