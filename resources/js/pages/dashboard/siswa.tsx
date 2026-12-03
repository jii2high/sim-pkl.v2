import { Head } from '@inertiajs/react';
import { FlowMap } from '@/components/dashboard/flow-map';
import { NextStepCard } from '@/components/dashboard/next-step-card';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { copy } from '@/copy';
import type { DashboardProps } from '@/types/dashboard';

export default function SiswaDashboard({
    nextStep,
    flow,
    supervisor,
    company,
    faq,
    hubinContact,
}: DashboardProps) {
    return (
        <>
            <Head title={copy.nav.beranda} />
            <div className="space-y-6">
                <div className="space-y-1">
                    <h1 className="text-headline-lg">{copy.nav.beranda}</h1>
                    <p className="text-body-md text-muted-foreground">
                        Ringkasan langkah PKL-mu.
                    </p>
                </div>

                {nextStep && <NextStepCard step={nextStep} />}

                {flow && (
                    <section className="space-y-2">
                        <h2 className="text-headline-sm">Posisi dalam alur</h2>
                        <FlowMap flow={flow} />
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

                {faq.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Pertanyaan umum
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {faq.map((item) => (
                                <div key={item.question} className="space-y-1">
                                    <p className="font-medium">
                                        {item.question}
                                    </p>
                                    <p className="text-body-sm text-muted-foreground">
                                        {item.answer}
                                    </p>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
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
