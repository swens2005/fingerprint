import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import BudgetController from '@/actions/App/Http/Controllers/BudgetController';
import ImportController from '@/actions/App/Http/Controllers/ImportController';
import RecurringController from '@/actions/App/Http/Controllers/RecurringController';
import ReportController from '@/actions/App/Http/Controllers/ReportController';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
import { TubeMeter } from '@/components/tube-meter';
import type { Tube } from '@/components/tube-meter';
import { Button } from '@/components/ui/button';
import { overview } from '@/routes';
import allSorted from '../../images/empty-all-sorted.webp';
import nothingImported from '../../images/empty-nothing-imported.webp';
import lab from '../../images/lab.webp';

type Props = {
    transactions: number;
    unsorted: number;
    categories: number;
    rules: number;
    covers: string | null;
    lastImport: { date: string | null; new: number } | null;
    month: string | null;
    tubes: { categoryId: number; name: string; spent: string; tube: Tube }[];
    due: {
        id: number;
        name: string;
        interval: string;
        amount: string;
        next: string;
        nextIso: string;
    }[];
};

const link = 'underline underline-offset-4';

export default function Overview({
    transactions,
    unsorted,
    categories,
    rules,
    covers,
    lastImport,
    month,
    tubes,
    due,
}: Props) {
    const empty = transactions === 0;

    return (
        <>
            <Head title="Overview" />

            <div className="flex flex-col gap-6 pb-8">
                <header className="relative overflow-hidden border-b bg-background">
                    <img
                        src={lab}
                        alt=""
                        width={1600}
                        height={900}
                        className="absolute inset-0 size-full object-cover object-[78%_45%]"
                    />
                    <div className="absolute inset-0 bg-background/90 sm:bg-transparent sm:bg-linear-to-r sm:from-background sm:from-10% sm:via-background/90 sm:via-40% sm:to-background/10" />
                    <div className="relative flex max-w-xl flex-col gap-1.5 px-4 py-9">
                        <p className="lab-label">The desk</p>
                        <h1 className="font-display text-3xl leading-tight font-extrabold sm:text-4xl">
                            Overview
                        </h1>
                        <p>
                            {empty
                                ? 'Nothing has been imported yet.'
                                : `${transactions === 1 ? '1 transaction' : `${transactions.toLocaleString('en-US')} transactions`}, ${covers}.`}
                        </p>
                    </div>
                </header>

                {empty ? (
                    <div className="flex flex-col items-center gap-4 px-4 text-center">
                        <img
                            src={nothingImported}
                            alt=""
                            width={640}
                            height={427}
                            className="w-full max-w-xs"
                        />
                        <p className="max-w-prose">
                            The case file is empty. Import a bank export to
                            start.
                        </p>
                        <Button asChild>
                            <Link href={ImportController.index()}>
                                Import a bank export
                            </Link>
                        </Button>
                    </div>
                ) : (
                    <>
                        <ul className="grid gap-3 px-4 sm:grid-cols-2 xl:grid-cols-4">
                            {unsorted === 0 ? (
                                <Tile label="Unidentified prints">
                                    <img
                                        src={allSorted}
                                        alt=""
                                        width={640}
                                        height={427}
                                        className="w-28"
                                    />
                                    <p>Every transaction has a category.</p>
                                </Tile>
                            ) : (
                                <Tile label="Unidentified prints" todo>
                                    <Big>{unsorted}</Big>
                                    <p>
                                        {unsorted === 1
                                            ? 'transaction is unsorted'
                                            : 'transactions are unsorted'}
                                    </p>
                                    <Button asChild className="mt-2 self-start">
                                        <Link
                                            href={TransactionController.index({
                                                query: { category: 'unsorted' },
                                            })}
                                        >
                                            Sort{' '}
                                            {unsorted === 1 ? 'it' : 'them'}
                                        </Link>
                                    </Button>
                                </Tile>
                            )}
                            <Tile label="Evidence tags">
                                <Big>{categories}</Big>
                                <p>
                                    {categories === 1
                                        ? 'category'
                                        : 'categories'}
                                </p>
                            </Tile>
                            <Tile label="Known prints">
                                <Big>{rules}</Big>
                                <p>{rules === 1 ? 'rule' : 'rules'}</p>
                            </Tile>
                            {lastImport && (
                                <Tile label="New evidence">
                                    <p className="py-1.5 font-display text-xl leading-tight font-extrabold">
                                        {lastImport.date}
                                    </p>
                                    <p>last import, {lastImport.new} new</p>
                                </Tile>
                            )}
                        </ul>

                        <div className="grid gap-3 px-4 lg:grid-cols-2">
                            <Box
                                id="bench"
                                label="The lab bench"
                                title={`${month} against your budgets`}
                            >
                                {tubes.length === 0 ? (
                                    <p className="text-muted-foreground">
                                        No budget amounts are set yet.
                                    </p>
                                ) : (
                                    <ul className="flex flex-col gap-4">
                                        {tubes.map((row) => (
                                            <li
                                                key={row.categoryId}
                                                className="flex flex-col gap-1"
                                            >
                                                <p className="flex flex-wrap justify-between gap-x-4 font-semibold">
                                                    <span>{row.name}</span>
                                                    <span className="tabular-nums">
                                                        {row.spent} spent
                                                    </span>
                                                </p>
                                                <TubeMeter tube={row.tube} />
                                            </li>
                                        ))}
                                    </ul>
                                )}
                                <p>
                                    <Link
                                        href={BudgetController.index()}
                                        className={link}
                                    >
                                        {tubes.length === 0
                                            ? 'Set budgets'
                                            : 'All budgets'}
                                    </Link>
                                </p>
                            </Box>

                            <Box
                                id="due"
                                label="Repeat offenders"
                                title="Due next"
                            >
                                {due.length === 0 ? (
                                    <p className="text-muted-foreground">
                                        No repeating payments are expected.
                                    </p>
                                ) : (
                                    <ul className="flex flex-col divide-y">
                                        {due.map((payment) => (
                                            <li
                                                key={payment.id}
                                                className="flex flex-wrap justify-between gap-x-4 gap-y-0.5 py-2"
                                            >
                                                <span>
                                                    {payment.name}
                                                    <span className="block text-sm text-muted-foreground">
                                                        {payment.interval}
                                                    </span>
                                                </span>
                                                <span className="whitespace-nowrap tabular-nums">
                                                    {payment.amount} ·{' '}
                                                    <time
                                                        dateTime={
                                                            payment.nextIso
                                                        }
                                                    >
                                                        {payment.next}
                                                    </time>
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                                <p className="flex flex-wrap gap-x-5 gap-y-1">
                                    <Link
                                        href={RecurringController.index()}
                                        className={link}
                                    >
                                        All recurring payments
                                    </Link>
                                    <Link
                                        href={ReportController.index()}
                                        className={link}
                                    >
                                        See the report
                                    </Link>
                                </p>
                            </Box>
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

function Tile({
    label,
    todo = false,
    children,
}: {
    label: string;
    todo?: boolean;
    children: ReactNode;
}) {
    return (
        <li
            className={`flex min-w-0 flex-col gap-1 rounded-2xl border bg-card p-4 ${todo ? 'border-primary' : ''}`}
        >
            <h2 className="lab-label">{label}</h2>
            {children}
        </li>
    );
}

function Big({ children }: { children: ReactNode }) {
    return (
        <p className="font-display text-3xl leading-tight font-extrabold tabular-nums">
            {children}
        </p>
    );
}

function Box({
    id,
    label,
    title,
    children,
}: {
    id: string;
    label: string;
    title: string;
    children: ReactNode;
}) {
    return (
        <section
            aria-labelledby={`${id}-title`}
            className="flex min-w-0 flex-col gap-3.5 rounded-2xl border bg-card p-4"
        >
            <div>
                <p className="lab-label">{label}</p>
                <h2
                    id={`${id}-title`}
                    className="font-display text-xl leading-tight font-extrabold"
                >
                    {title}
                </h2>
            </div>
            {children}
        </section>
    );
}

Overview.layout = {
    breadcrumbs: [
        {
            title: 'Overview',
            href: overview(),
        },
    ],
};
