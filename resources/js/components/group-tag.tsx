import type { ReactNode } from 'react';

/**
 * An evidence tag with the name of a category group. The color comes from
 * the group ("bills", "food", ...); the name is always written out.
 */
export function GroupTag({
    group,
    children,
}: {
    group: string;
    children: ReactNode;
}) {
    return (
        <span className="evidence-tag" data-group={group}>
            {children}
        </span>
    );
}
