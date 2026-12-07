import {
    closestCenter,
    DndContext,
    KeyboardSensor,
    PointerSensor,
    useSensor,
    useSensors,
    type DragEndEvent,
} from '@dnd-kit/core';
import { restrictToVerticalAxis } from '@dnd-kit/modifiers';
import {
    arrayMove,
    SortableContext,
    sortableKeyboardCoordinates,
    useSortable,
    verticalListSortingStrategy,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Head, Link, router } from '@inertiajs/react';
import { ChevronLeft, GripVertical } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import { copy } from '@/copy';
import { formatDate } from '@/lib/datetime';
import { cn } from '@/lib/utils';
import type { DefenseSessionStudent } from '@/types/defense';

type SessionMeta = {
    date: string;
    starts_at: string;
    ends_at: string;
    room: string;
    examiner: string | null;
};

function SortableRow({
    row,
    index,
}: {
    row: DefenseSessionStudent;
    index: number;
}) {
    const {
        attributes,
        listeners,
        setNodeRef,
        transform,
        transition,
        isDragging,
    } = useSortable({ id: row.id });

    return (
        <li
            ref={setNodeRef}
            style={{
                transform: CSS.Transform.toString(transform),
                transition,
            }}
            className={cn(
                'grid grid-cols-[auto_auto_1fr_auto] items-center gap-3 border-b p-3 last:border-b-0',
                isDragging && 'bg-muted/60',
            )}
        >
            <button
                type="button"
                aria-label={`Geser ${row.student}`}
                className="flex min-h-touch min-w-touch cursor-grab items-center justify-center rounded-md text-muted-foreground hover:bg-muted active:cursor-grabbing"
                {...attributes}
                {...listeners}
            >
                <GripVertical className="size-4" aria-hidden />
            </button>
            <span className="data-tabular w-6 text-right text-label-sm text-muted-foreground">
                {index + 1}
            </span>
            <div className="min-w-0">
                <p className="text-body-sm font-medium">{row.student}</p>
                <p className="data-tabular text-label-sm text-muted-foreground">
                    {row.nis} · {row.classroom ?? '-'}
                </p>
            </div>
        </li>
    );
}

export default function DefenseSessionPage({
    session,
    rows,
    reorder_url,
}: {
    session: SessionMeta;
    rows: DefenseSessionStudent[];
    reorder_url: string;
}) {
    const [items, setItems] = useState(rows);
    const [processing, setProcessing] = useState(false);
    const [dirty, setDirty] = useState(false);

    const sensors = useSensors(
        useSensor(PointerSensor),
        useSensor(KeyboardSensor, {
            coordinateGetter: sortableKeyboardCoordinates,
        }),
    );

    const onDragEnd = (event: DragEndEvent): void => {
        const { active, over } = event;

        if (over === null || active.id === over.id) {
            return;
        }

        setItems((current) => {
            const oldIndex = current.findIndex((row) => row.id === active.id);
            const newIndex = current.findIndex((row) => row.id === over.id);

            if (oldIndex === -1 || newIndex === -1) {
                return current;
            }

            return arrayMove(current, oldIndex, newIndex);
        });
        setDirty(true);
    };

    const save = (): void => {
        setProcessing(true);
        router.patch(
            reorder_url,
            { schedule_ids: items.map((row) => row.id) },
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
                onSuccess: () => setDirty(false),
            },
        );
    };

    return (
        <>
            <Head title={`Sesi sidang ${session.starts_at}`} />

            <div className="space-y-6">
                <div className="space-y-2">
                    <Button asChild variant="ghost" size="sm" className="-ml-2">
                        <Link href="/sidang?tab=jadwal">
                            <ChevronLeft aria-hidden /> Jadwal sidang
                        </Link>
                    </Button>
                    <Heading
                        title={`Sesi ${session.starts_at}–${session.ends_at}`}
                        description={`${formatDate(session.date)} · ${session.room} · ${session.examiner ?? '-'}`}
                    />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="text-body-sm text-muted-foreground">
                        Geser untuk mengubah urutan siswa pada sesi ini.
                    </p>
                    <Button
                        type="button"
                        onClick={save}
                        disabled={processing || !dirty}
                    >
                        {processing && <Spinner />} Simpan urutan
                    </Button>
                </div>

                <Card className="gap-0 overflow-hidden py-0">
                    <div className="grid grid-cols-[auto_auto_1fr_auto] gap-3 border-b bg-muted/50 p-3 text-label-sm font-semibold text-muted-foreground">
                        <span className="w-11" />
                        <span className="w-6 text-right">No.</span>
                        <span>Nama siswa</span>
                    </div>

                    <DndContext
                        sensors={sensors}
                        collisionDetection={closestCenter}
                        modifiers={[restrictToVerticalAxis]}
                        onDragEnd={onDragEnd}
                    >
                        <SortableContext
                            items={items.map((row) => row.id)}
                            strategy={verticalListSortingStrategy}
                        >
                            <ul>
                                {items.map((row, index) => (
                                    <SortableRow
                                        key={row.id}
                                        row={row}
                                        index={index}
                                    />
                                ))}
                            </ul>
                        </SortableContext>
                    </DndContext>
                </Card>
            </div>
        </>
    );
}

DefenseSessionPage.layout = {
    breadcrumbs: [
        { title: copy.defense.jadwal, href: '/sidang?tab=jadwal' },
        { title: 'Sesi', href: '#' },
    ],
};
