import { usePage } from '@inertiajs/react';

/**
 * The public demo's strip: on every page, so nobody takes the made-up
 * household for someone's real money. Shows nothing in the real app.
 */
export function DemoStrip({ boxed = false }: { boxed?: boolean }) {
    const { demo } = usePage().props;

    if (!demo) {
        return null;
    }

    return (
        <p
            role="note"
            data-test="demo-strip"
            className={
                boxed
                    ? 'rounded-md border border-primary/60 bg-primary/10 px-3 py-2 text-sm'
                    : 'border-b border-primary/60 bg-primary/10 px-6 py-2 text-sm md:px-4'
            }
        >
            <strong className="font-semibold">Demo.</strong> Every name and
            amount here is made up. It starts fresh every night.
        </p>
    );
}
