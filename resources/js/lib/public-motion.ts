import { useEffect } from 'react';

/**
 * Public-only motion (DESIGN §Motion, M2.4-2). Lenis smooth scroll plus a
 * capped GSAP reveal of `[data-motion]` blocks. When the user prefers reduced
 * motion nothing is imported at all; content is plain HTML either way.
 */
export function usePublicMotion(): void {
    useEffect(() => {
        const reduced = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;

        if (reduced) {
            return;
        }

        let cleanup: (() => void) | undefined;
        let cancelled = false;

        void (async () => {
            const [{ gsap }, { default: Lenis }] = await Promise.all([
                import('gsap'),
                import('lenis'),
            ]);

            if (cancelled) {
                return;
            }

            document.documentElement.dataset.motion = 'on';

            const lenis = new Lenis({ duration: 0.6 });
            let frame = 0;

            const raf = (time: number): void => {
                lenis.raf(time);
                frame = requestAnimationFrame(raf);
            };

            frame = requestAnimationFrame(raf);

            const targets = Array.from(
                document.querySelectorAll<HTMLElement>('[data-motion]'),
            ).slice(0, 8);

            const tween = gsap.fromTo(
                targets,
                { opacity: 0, y: 16 },
                {
                    opacity: 1,
                    y: 0,
                    duration: 0.6,
                    stagger: 0.08,
                    ease: 'power2.out',
                    overwrite: true,
                },
            );

            cleanup = (): void => {
                cancelAnimationFrame(frame);
                lenis.destroy();
                tween.kill();
                delete document.documentElement.dataset.motion;
            };
        })();

        return () => {
            cancelled = true;
            cleanup?.();
        };
    }, []);
}
