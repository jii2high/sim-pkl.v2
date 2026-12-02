import { Head } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { copy } from '@/copy';
import type { ExternalLinkPerson, FallbackReport } from '@/types/external';
import { FallbackTtdTab } from './fallback-ttd-tab';
import { LinkEksternalTab } from './link-eksternal-tab';

const TABS = [
    { key: 'link', label: 'Link Eksternal' },
    { key: 'fallback', label: 'Fallback TTD' },
    { key: 'macet', label: 'Step Eksternal Macet' },
];

export default function HubinTindakLanjutIndex({
    tab,
    people,
    reports,
}: {
    tab: string;
    people: ExternalLinkPerson[];
    reports: FallbackReport[];
}) {
    const [active, setActive] = useState(tab);

    return (
        <>
            <Head title={copy.nav.tindakLanjut} />

            <div className="space-y-6">
                <Heading
                    title={copy.nav.tindakLanjut}
                    description="Kelola tautan penanda tangan eksternal dan fallback tanda tangan."
                />

                <nav
                    className="flex flex-wrap gap-2"
                    aria-label="Tab Tindak Lanjut"
                >
                    {TABS.map((item) => (
                        <button
                            key={item.key}
                            type="button"
                            onClick={() => setActive(item.key)}
                            className={
                                item.key === active
                                    ? 'rounded-md border border-primary bg-primary px-3 py-1.5 text-label-md text-primary-foreground'
                                    : 'rounded-md border px-3 py-1.5 text-label-md text-muted-foreground'
                            }
                        >
                            {item.label}
                        </button>
                    ))}
                </nav>

                {active === 'link' && <LinkEksternalTab people={people} />}

                {active === 'fallback' && <FallbackTtdTab reports={reports} />}

                {active === 'macet' && (
                    <p className="rounded-lg border border-dashed p-6 text-center text-body-sm text-muted-foreground">
                        Pemantauan step eksternal macet tersedia pada tahap
                        berikutnya.
                    </p>
                )}
            </div>
        </>
    );
}

HubinTindakLanjutIndex.layout = {
    breadcrumbs: [{ title: copy.nav.tindakLanjut, href: '/tindak-lanjut' }],
};
