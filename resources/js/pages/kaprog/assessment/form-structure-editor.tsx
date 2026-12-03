import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';

export type ItemPayload = {
    label: string;
    description: string;
};

export type SectionPayload = {
    title: string;
    description: string;
    items: ItemPayload[];
};

export function emptyItem(): ItemPayload {
    return { label: '', description: '' };
}

export function emptySection(index: number): SectionPayload {
    return {
        title: `Bagian ${index + 1}`,
        description: '',
        items: [],
    };
}

function move<T>(items: T[], from: number, to: number): T[] {
    if (to < 0 || to >= items.length) {
        return items;
    }

    const next = [...items];
    const [moved] = next.splice(from, 1);
    next.splice(to, 0, moved);

    return next;
}

/**
 * BR-44: Bagian -> Butir editor. A section may be explanatory text only, and a
 * scored item may carry a long description. Order is the array order; the
 * server stores it as `sort_order`.
 */
export function FormStructureEditor({
    sections,
    disabled,
    errorFor,
    onChange,
}: {
    sections: SectionPayload[];
    disabled: boolean;
    errorFor: (path: string) => string | undefined;
    onChange: (sections: SectionPayload[]) => void;
}) {
    const updateSection = (index: number, patch: Partial<SectionPayload>) => {
        onChange(
            sections.map((section, current) =>
                current === index ? { ...section, ...patch } : section,
            ),
        );
    };

    const updateItem = (
        sectionIndex: number,
        itemIndex: number,
        patch: Partial<ItemPayload>,
    ) => {
        updateSection(sectionIndex, {
            items: sections[sectionIndex].items.map((item, current) =>
                current === itemIndex ? { ...item, ...patch } : item,
            ),
        });
    };

    return (
        <div className="space-y-4">
            <InputError message={errorFor('sections')} />

            {sections.map((section, sectionIndex) => (
                <section
                    key={`section-${sectionIndex}`}
                    className="space-y-3 rounded-lg border bg-muted/20 p-4"
                    aria-label={`Bagian ${sectionIndex + 1}`}
                >
                    <div className="flex items-center justify-between gap-2">
                        <h3 className="text-label-lg font-semibold">
                            Bagian {sectionIndex + 1}
                        </h3>
                        <OrderButtons
                            disableUp={disabled || sectionIndex === 0}
                            disableDown={
                                disabled || sectionIndex === sections.length - 1
                            }
                            disableRemove={disabled || sections.length === 1}
                            removeLabel={`Hapus bagian ${sectionIndex + 1}`}
                            onUp={() =>
                                onChange(
                                    move(
                                        sections,
                                        sectionIndex,
                                        sectionIndex - 1,
                                    ),
                                )
                            }
                            onDown={() =>
                                onChange(
                                    move(
                                        sections,
                                        sectionIndex,
                                        sectionIndex + 1,
                                    ),
                                )
                            }
                            onRemove={() =>
                                onChange(
                                    sections.filter(
                                        (_section, current) =>
                                            current !== sectionIndex,
                                    ),
                                )
                            }
                        />
                    </div>

                    <div className="grid gap-1">
                        <label
                            className="text-body-sm"
                            htmlFor={`section-${sectionIndex}-title`}
                        >
                            Judul bagian
                        </label>
                        <Input
                            id={`section-${sectionIndex}-title`}
                            value={section.title}
                            disabled={disabled}
                            aria-invalid={Boolean(
                                errorFor(`sections.${sectionIndex}.title`),
                            )}
                            onChange={(event) =>
                                updateSection(sectionIndex, {
                                    title: event.target.value,
                                })
                            }
                        />
                        <InputError
                            message={errorFor(`sections.${sectionIndex}.title`)}
                        />
                    </div>

                    <div className="grid gap-1">
                        <label
                            className="text-body-sm"
                            htmlFor={`section-${sectionIndex}-description`}
                        >
                            Teks penjelas (opsional)
                        </label>
                        <Textarea
                            id={`section-${sectionIndex}-description`}
                            value={section.description}
                            disabled={disabled}
                            rows={2}
                            onChange={(event) =>
                                updateSection(sectionIndex, {
                                    description: event.target.value,
                                })
                            }
                        />
                        <p className="text-body-sm text-muted-foreground">
                            Bagian boleh berupa teks penjelas saja, tanpa butir.
                        </p>
                        <InputError
                            message={errorFor(
                                `sections.${sectionIndex}.description`,
                            )}
                        />
                    </div>

                    <div className="space-y-3">
                        {section.items.map((item, itemIndex) => (
                            <div
                                key={`item-${sectionIndex}-${itemIndex}`}
                                className="space-y-2 rounded-md border bg-card p-3"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <p className="text-label-md font-medium">
                                        Butir {itemIndex + 1}
                                    </p>
                                    <OrderButtons
                                        disableUp={disabled || itemIndex === 0}
                                        disableDown={
                                            disabled ||
                                            itemIndex ===
                                                section.items.length - 1
                                        }
                                        disableRemove={disabled}
                                        removeLabel={`Hapus butir ${itemIndex + 1}`}
                                        onUp={() =>
                                            updateSection(sectionIndex, {
                                                items: move(
                                                    section.items,
                                                    itemIndex,
                                                    itemIndex - 1,
                                                ),
                                            })
                                        }
                                        onDown={() =>
                                            updateSection(sectionIndex, {
                                                items: move(
                                                    section.items,
                                                    itemIndex,
                                                    itemIndex + 1,
                                                ),
                                            })
                                        }
                                        onRemove={() =>
                                            updateSection(sectionIndex, {
                                                items: section.items.filter(
                                                    (_item, current) =>
                                                        current !== itemIndex,
                                                ),
                                            })
                                        }
                                    />
                                </div>

                                <div className="grid gap-1">
                                    <label
                                        className="text-body-sm"
                                        htmlFor={`item-${sectionIndex}-${itemIndex}-label`}
                                    >
                                        Label butir
                                    </label>
                                    <Input
                                        id={`item-${sectionIndex}-${itemIndex}-label`}
                                        value={item.label}
                                        disabled={disabled}
                                        onChange={(event) =>
                                            updateItem(
                                                sectionIndex,
                                                itemIndex,
                                                { label: event.target.value },
                                            )
                                        }
                                    />
                                    <InputError
                                        message={errorFor(
                                            `sections.${sectionIndex}.items.${itemIndex}.label`,
                                        )}
                                    />
                                </div>

                                <div className="grid gap-1">
                                    <label
                                        className="text-body-sm"
                                        htmlFor={`item-${sectionIndex}-${itemIndex}-description`}
                                    >
                                        Deskripsi panjang (opsional)
                                    </label>
                                    <Textarea
                                        id={`item-${sectionIndex}-${itemIndex}-description`}
                                        value={item.description}
                                        disabled={disabled}
                                        rows={2}
                                        onChange={(event) =>
                                            updateItem(
                                                sectionIndex,
                                                itemIndex,
                                                {
                                                    description:
                                                        event.target.value,
                                                },
                                            )
                                        }
                                    />
                                </div>
                            </div>
                        ))}

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={disabled}
                            onClick={() =>
                                updateSection(sectionIndex, {
                                    items: [...section.items, emptyItem()],
                                })
                            }
                        >
                            <Plus aria-hidden /> Tambah butir
                        </Button>
                    </div>
                </section>
            ))}

            <Button
                type="button"
                variant="outline"
                disabled={disabled}
                onClick={() =>
                    onChange([...sections, emptySection(sections.length)])
                }
            >
                <Plus aria-hidden /> Tambah bagian
            </Button>
        </div>
    );
}

function OrderButtons({
    disableUp,
    disableDown,
    disableRemove,
    removeLabel,
    onUp,
    onDown,
    onRemove,
}: {
    disableUp: boolean;
    disableDown: boolean;
    disableRemove: boolean;
    removeLabel: string;
    onUp: () => void;
    onDown: () => void;
    onRemove: () => void;
}) {
    return (
        <div className="flex items-center gap-1">
            <Button
                type="button"
                variant="ghost"
                size="icon"
                aria-label="Naikkan urutan"
                disabled={disableUp}
                onClick={onUp}
            >
                <ArrowUp aria-hidden />
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                aria-label="Turunkan urutan"
                disabled={disableDown}
                onClick={onDown}
            >
                <ArrowDown aria-hidden />
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="icon"
                aria-label={removeLabel}
                disabled={disableRemove}
                onClick={onRemove}
            >
                <Trash2 aria-hidden />
            </Button>
        </div>
    );
}
