import { Link } from '@inertiajs/react';
import {
    ArrowLeftRight,
    ChartColumn,
    LayoutGrid,
    PiggyBank,
    List,
    ListChecks,
    Repeat,
    Tags,
    Upload,
} from 'lucide-react';
import BudgetController from '@/actions/App/Http/Controllers/BudgetController';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import CompareController from '@/actions/App/Http/Controllers/CompareController';
import ImportController from '@/actions/App/Http/Controllers/ImportController';
import RecurringController from '@/actions/App/Http/Controllers/RecurringController';
import ReportController from '@/actions/App/Http/Controllers/ReportController';
import RuleController from '@/actions/App/Http/Controllers/RuleController';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { overview } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Overview',
        href: overview(),
        icon: LayoutGrid,
    },
    {
        title: 'Report',
        href: ReportController.index(),
        icon: ChartColumn,
    },
    {
        title: 'Compare',
        href: CompareController.index(),
        icon: ArrowLeftRight,
    },
    {
        title: 'Budgets',
        href: BudgetController.index(),
        icon: PiggyBank,
    },
    {
        title: 'Recurring',
        href: RecurringController.index(),
        icon: Repeat,
    },
    {
        title: 'Transactions',
        href: TransactionController.index(),
        icon: List,
    },
    {
        title: 'Categories',
        href: CategoryController.index(),
        icon: Tags,
    },
    {
        title: 'Rules',
        href: RuleController.index(),
        icon: ListChecks,
    },
    {
        title: 'Import',
        href: ImportController.index(),
        icon: Upload,
    },
];

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={overview()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
