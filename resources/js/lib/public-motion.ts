import { useEffect } from 'react';
import { useMotion } from '@/hooks/use-motion';

/**
 * Public-only motion (DESIGN §Motion, M2.4-2). Lenis smooth scrolling plus a
 * capped GSAP reveal of `[data-motion]` blocks, triggered as each block enters
 * the viewport. The animation preference in the profile wins over the OS
 * setting; when motion is off nothing is imported and the page is plain HTML.
 */
export function usePublicMotion(): void {
    const { enabled } = useMotion();

    useEffect(() => {
        if (!enabled) {
            return;
        }

        let cleanup: (() => void) | undefined;
        let cancelled = false;

        void (async () => {
            const [{ gsap }, { ScrollTrigger }, { default: Lenis }] =
                await Promise.all([
                    import('gsap'),
                    import('gsap/ScrollTrigger'),
                    import('lenis'),
                ]);

            if (cancelled) {
                return;
            }

            gsap.registerPlugin(ScrollTrigger);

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

            const tweens = targets.map((target) =>
                gsap.fromTo(
                    target,
                    { opacity: 0, y: 16 },
                    {
                        opacity: 1,
                        y: 0,
                        duration: 0.6,
                        ease: 'power2.out',
                        overwrite: true,
                        scrollTrigger: {
                            trigger: target,
                            start: 'top 85%',
                            once: true,
                        },
                    },
                ),
            );

            cleanup = (): void => {
                cancelAnimationFrame(frame);
                lenis.destroy();
                tweens.forEach((tween) => {
                    tween.scrollTrigger?.kill();
                    tween.kill();
                });
                ScrollTrigger.getAll().forEach((trigger) => trigger.kill());
            };
        })();

        return () => {
            cancelled = true;
            cleanup?.();
        };
    }, [enabled]);
}
