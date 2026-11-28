import { usePage } from '@inertiajs/react';
import { DemoStrip } from '@/components/demo-strip';
import type { AuthLayoutProps } from '@/types';
import badge from '../../../images/badge.webp';
import signIn from '../../../images/sign-in.webp';

/**
 * The lab door: the sign-in picture fills the page, the form sits in a
 * card on the calm left side. The picture is decoration.
 */
export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name, demo } = usePage().props;

    return (
        <div className="relative min-h-svh bg-background">
            <img
                src={signIn}
                alt=""
                width={1600}
                height={900}
                className="absolute inset-0 size-full object-cover object-[82%_50%]"
            />
            <div className="absolute inset-0 bg-background/85 md:bg-transparent md:bg-linear-to-r md:from-background md:via-background/80 md:to-transparent" />

            <main className="relative flex min-h-svh items-center p-4 md:p-16">
                <div className="flex w-full max-w-sm flex-col gap-6 rounded-2xl border bg-card p-6 shadow-xl">
                    <div className="flex items-center gap-3">
                        <img
                            src={badge}
                            alt=""
                            width={96}
                            height={96}
                            className="size-12 shrink-0"
                        />
                        <div className="grid">
                            <span className="font-display text-xl leading-none font-extrabold">
                                {name}
                            </span>
                            <span className="lab-label">Money lab</span>
                        </div>
                    </div>

                    <div className="flex flex-col gap-1">
                        <h1 className="font-display text-2xl leading-tight font-extrabold">
                            {demo ? 'Step into the lab' : title}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {demo
                                ? 'No account needed. Have a look around.'
                                : description}
                        </p>
                    </div>

                    {children}

                    {demo && <DemoStrip boxed />}
                </div>
            </main>
        </div>
    );
}
