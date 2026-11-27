import type { InertiaLinkProps } from '@inertiajs/react';
import type { ComponentType, SVGProps } from 'react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: ComponentType<SVGProps<SVGSVGElement>> | null;
    /** Shows the number of unsorted transactions next to the title. */
    count?: 'unsorted';
    isActive?: boolean;
};
