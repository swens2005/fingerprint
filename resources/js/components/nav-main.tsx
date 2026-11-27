import { Link, usePage } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { NavItem } from '@/types';

export function NavMain({ items }: { items: NavItem[] }) {
    const { isCurrentUrl } = useCurrentUrl();
    const { unsorted } = usePage().props;

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel>Stations</SidebarGroupLabel>
            <SidebarMenu>
                {items.map((item) => (
                    <SidebarMenuItem key={item.title}>
                        <SidebarMenuButton
                            asChild
                            isActive={isCurrentUrl(item.href)}
                            tooltip={{ children: item.title }}
                            className="h-10 font-semibold text-muted-foreground data-[active=true]:font-semibold data-[active=true]:shadow-[inset_3px_0_0_var(--teal)] [&>svg]:size-5!"
                        >
                            <Link href={item.href} prefetch>
                                {item.icon && <item.icon />}
                                <span>{item.title}</span>
                                {item.count === 'unsorted' && unsorted > 0 && (
                                    <span className="ml-auto rounded-full bg-primary px-2 text-xs/5 font-semibold text-primary-foreground tabular-nums group-data-[collapsible=icon]:hidden">
                                        {unsorted}
                                        <span className="sr-only">
                                            {' '}
                                            unsorted
                                        </span>
                                    </span>
                                )}
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                ))}
            </SidebarMenu>
        </SidebarGroup>
    );
}
