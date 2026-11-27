import { Link } from '@inertiajs/react';
import BudgetController from '@/actions/App/Http/Controllers/BudgetController';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import CompareController from '@/actions/App/Http/Controllers/CompareController';
import ImportController from '@/actions/App/Http/Controllers/ImportController';
import RecurringController from '@/actions/App/Http/Controllers/RecurringController';
import ReportController from '@/actions/App/Http/Controllers/ReportController';
import RuleController from '@/actions/App/Http/Controllers/RuleController';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
import AppLogo from '@/components/app-logo';
import {
    BudgetsIcon,
    CategoriesIcon,
    CompareIcon,
    ImportIcon,
    OverviewIcon,
    RecurringIcon,
    ReportIcon,
    RulesIcon,
    TransactionsIcon,
} from '@/components/lab-icons';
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
        icon: OverviewIcon,
    },
    {
        title: 'Report',
        href: ReportController.index(),
        icon: ReportIcon,
    },
    {
        title: 'Compare',
        href: CompareController.index(),
        icon: CompareIcon,
    },
    {
        title: 'Budgets',
        href: BudgetController.index(),
        icon: BudgetsIcon,
    },
    {
        title: 'Recurring',
        href: RecurringController.index(),
        icon: RecurringIcon,
    },
    {
        title: 'Transactions',
        href: TransactionController.index(),
        icon: TransactionsIcon,
        count: 'unsorted',
    },
    {
        title: 'Categories',
        href: CategoryController.index(),
        icon: CategoriesIcon,
    },
    {
        title: 'Rules',
        href: RuleController.index(),
        icon: RulesIcon,
    },
    {
        title: 'Import',
        href: ImportController.index(),
        icon: ImportIcon,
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
