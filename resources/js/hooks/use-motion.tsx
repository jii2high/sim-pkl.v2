import { useSyncExternalStore } from 'react';

export type AnimationPreference = 'system' | 'on' | 'off';

type UseMotionReturn = {
    readonly animation: AnimationPreference;
    readonly enabled: boolean;
    readonly updateAnimation: (next: AnimationPreference) => void;
};

const STORAGE_KEY = 'animation';
const listeners = new Set<() => void>();
let current: AnimationPreference = 'system';

const reducedQuery = (): MediaQueryList | null => {
    if (typeof window === 'undefined') {
        return null;
    }

    return window.matchMedia('(prefers-reduced-motion: reduce)');
};

/** Resolve the preference together with the OS reduced-motion setting. */
export function isMotionEnabled(
    preference: AnimationPreference = current,
): boolean {
    if (preference === 'on') {
        return true;
    }

    if (preference === 'off') {
        return false;
    }

    return !(reducedQuery()?.matches ?? false);
}

const setCookie = (value: string): void => {
    if (typeof document === 'undefined') {
        return;
    }

    const maxAge = 365 * 24 * 60 * 60;
    document.cookie = `${STORAGE_KEY}=${value};path=/;max-age=${maxAge};SameSite=Lax`;
};

const applyDocumentFlag = (): void => {
    if (typeof document === 'undefined') {
        return;
    }

    document.documentElement.dataset.motion = isMotionEnabled() ? 'on' : 'off';
};

const subscribe = (callback: () => void): (() => void) => {
    listeners.add(callback);

    return () => listeners.delete(callback);
};

const notify = (): void => listeners.forEach((listener) => listener());

export function initializeMotion(): void {
    if (typeof window === 'undefined') {
        return;
    }

    const stored = window.localStorage.getItem(
        STORAGE_KEY,
    ) as AnimationPreference | null;

    if (stored === null) {
        window.localStorage.setItem(STORAGE_KEY, 'system');
        setCookie('system');
    }

    current = stored === 'on' || stored === 'off' ? stored : 'system';
    applyDocumentFlag();
    reducedQuery()?.addEventListener('change', applyDocumentFlag);
}

export function useMotion(): UseMotionReturn {
    const animation = useSyncExternalStore(
        subscribe,
        () => current,
        () => 'system' as AnimationPreference,
    );

    const updateAnimation = (next: AnimationPreference): void => {
        current = next;
        window.localStorage.setItem(STORAGE_KEY, next);
        setCookie(next);
        applyDocumentFlag();
        notify();
    };

    return {
        animation,
        enabled: isMotionEnabled(animation),
        updateAnimation,
    } as const;
}
