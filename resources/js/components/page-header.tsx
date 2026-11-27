import type { ReactNode } from 'react';

/**
 * The top of a page: the small lab name ("Case file"), the plain title
 * as the page's heading, and an optional line of explanation.
 */
export function PageHeader({
    label,
    title,
    children,
}: {
    label: string;
    title: string;
    children?: ReactNode;
}) {
    return (
        <header className="flex flex-col gap-1.5">
            <p className="lab-label">{label}</p>
            <h1 className="font-display text-3xl leading-tight font-extrabold sm:text-4xl">
                {title}
            </h1>
            <div className="text-muted-foreground empty:hidden">{children}</div>
        </header>
    );
}
