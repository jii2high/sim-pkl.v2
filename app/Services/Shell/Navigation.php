<?php

namespace App\Services\Shell;

/**
 * Resolves the DESIGN role menu into Inertia props. The sidebar and the Siswa
 * bottom bar render the same data, so a menu change is one config edit.
 */
final class Navigation
{
    /**
     * @return list<array{title: string, href: string, icon: string|null}>
     */
    public function items(?string $role): array
    {
        if ($role === null) {
            return [];
        }

        /** @var list<array{title: string, href: string, icon?: string|null}> $items */
        $items = config('navigation.menus.'.$role, []);

        return array_map(
            fn (array $item): array => [
                'title' => $item['title'],
                'href' => $item['href'],
                'icon' => $item['icon'] ?? null,
            ],
            $items,
        );
    }

    /**
     * @return list<array{title: string, href: string, icon: string|null}>
     */
    public function bottom(?string $role): array
    {
        if ($role === null) {
            return [];
        }

        /** @var list<string> $hrefs */
        $hrefs = config('navigation.bottom.'.$role, []);

        return array_values(array_filter(
            $this->items($role),
            fn (array $item): bool => in_array($item['href'], $hrefs, true),
        ));
    }
}
