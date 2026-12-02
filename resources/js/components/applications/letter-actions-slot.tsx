import { router, useForm } from '@inertiajs/react';
import { CheckCheck, FileUp, Paperclip } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { delivered } from '@/routes/applications/letter';
import { upload } from '@/routes/applications/reply';
import type { ApplicationDetail } from '@/types/application';

/**
 * Slot `aksi-surat` (M5.1): the student marks the cover letter delivered and
 * uploads the company reply. The reply form stays disabled with a written
 * reason until delivery is marked (AC-70); the server repeats the guard.
 */
export function LetterActionsSlot({
    application,
}: {
    application: ApplicationDetail;
}) {
    const [marking, setMarking] = useState(false);
    const form = useForm<{ file: File | null }>({ file: null });

    const markDelivered = (): void => {
        router.patch(
            delivered.url(application.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setMarking(true),
                onFinish: () => setMarking(false),
            },
        );
    };

    const submitReply = (): void => {
        form.post(upload.url(application.id), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <Card className="gap-3 py-4" data-slot="aksi-surat">
            <CardHeader className="px-4">
                <CardTitle className="text-base">Surat perusahaan</CardTitle>
            </CardHeader>
            <CardContent className="space-y-4 px-4">
                {application.letter.can_mark_delivered && (
                    <Button
                        type="button"
                        className="w-full"
                        onClick={markDelivered}
                        disabled={marking}
                    >
                        {marking ? <Spinner /> : <CheckCheck aria-hidden />}
                        Saya sudah menyerahkan surat ke perusahaan
                    </Button>
                )}

                {application.letter.delivered_at && (
                    <p className="text-body-sm text-muted-foreground">
                        Surat ditandai diserahkan. Unggah surat balasan
                        perusahaan di bawah.
                    </p>
                )}

                {application.company_reply.view_url && (
                    <a
                        className="inline-flex items-center gap-2 text-body-sm font-medium text-primary underline"
                        href={application.company_reply.view_url}
                        target="_blank"
                        rel="noreferrer"
                    >
                        <Paperclip className="size-4" aria-hidden />
                        Lihat surat balasan
                    </a>
                )}

                <div className="grid gap-2">
                    <label
                        htmlFor="surat-balasan"
                        className="flex items-center gap-2 text-label-lg"
                    >
                        <FileUp className="size-4" aria-hidden />
                        Surat balasan perusahaan
                    </label>
                    <input
                        id="surat-balasan"
                        type="file"
                        accept=".pdf,.doc,.docx"
                        className="block w-full text-body-sm"
                        disabled={!application.company_reply.can_upload}
                        onChange={(event) =>
                            form.setData(
                                'file',
                                event.target.files?.[0] ?? null,
                            )
                        }
                    />
                    {!application.company_reply.can_upload &&
                        application.letter.can_mark_delivered && (
                            <p className="text-body-sm text-muted-foreground">
                                Tandai surat sudah diserahkan lebih dulu sebelum
                                mengunggah balasan.
                            </p>
                        )}
                    <InputError message={form.errors.file} />
                    <Button
                        type="button"
                        variant="outline"
                        className="w-full"
                        onClick={submitReply}
                        disabled={
                            !application.company_reply.can_upload ||
                            form.processing ||
                            form.data.file === null
                        }
                    >
                        {form.processing && <Spinner />} Unggah surat balasan
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}
