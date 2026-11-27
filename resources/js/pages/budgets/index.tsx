import { Form, Head } from '@inertiajs/react';
import BudgetController from '@/actions/App/Http/Controllers/BudgetController';
import { focusFirstError } from '@/components/form-field';
import { GroupTag } from '@/components/group-tag';
import { PageHeader } from '@/components/page-header';
import { PeriodFields } from '@/components/period-fields';
import { TubeMeter } from '@/components/tube-meter';
import type { Tube } from '@/components/tube-meter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Level = {
    budgetId: number;
    input: string;
    verdict: string | null;
    over: boolean;
};

type Line = {
    categoryId: number;
    name: string;
    group: string;
    groupKey: string;
    oneOff: boolean;
    spent: string;
    levels: Level[];
    tube: Tube | null;
};

type BudgetSummary = {
    id: number;
    name: string;
    total: string;
    verdict: string | null;
    over: boolean;
    leftOfIncome: string | null;
};

type Props = {
    from: string;
    to: string;
    periodLabel: string;
    budgets: BudgetSummary[];
    lines: Line[];
    spent: string;
    income: string;
};

export default function Budgets({
    from,
    to,
    periodLabel,
    budgets,
    lines,
    spent,
    income,
}: Props) {
    return (
        <>
            <Head title="Budgets" />

            <div className="flex flex-col gap-6 p-4">
                <PageHeader label="The lab bench" title="Budgets">
                    <p className="max-w-prose">
                        Three levels, each with an amount a month per category.
                        "Spent" is the monthly average over the months you
                        choose. Leave a field empty to set no amount.
                    </p>
                </PageHeader>

                <Form
                    {...BudgetController.index.form()}
                    className="flex max-w-3xl flex-wrap items-end gap-4"
                >
                    <PeriodFields from={from} to={to} />
                    <Button type="submit" variant="secondary">
                        Show
                    </Button>
                </Form>

                <p role="status" className="text-sm text-muted-foreground">
                    Spent is the monthly average over {periodLabel}. Income a
                    month: {income}. Spending in these categories a month:{' '}
                    {spent}.
                </p>

                {lines.length === 0 ? (
                    <p className="text-muted-foreground">
                        Add a spending category first.
                    </p>
                ) : (
                    <Form
                        {...BudgetController.update.form()}
                        options={{ preserveScroll: true }}
                        onError={focusFirstError}
                        className="flex flex-col gap-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <ul className="flex flex-col gap-3">
                                    {lines.map((line) => (
                                        <BudgetCard
                                            key={line.categoryId}
                                            line={line}
                                            budgets={budgets}
                                            errors={errors}
                                        />
                                    ))}
                                </ul>

                                <section
                                    aria-labelledby="totals-title"
                                    className="flex flex-col gap-3"
                                >
                                    <h2
                                        id="totals-title"
                                        className="font-display text-xl font-extrabold"
                                    >
                                        Total a month
                                    </h2>
                                    <ul className="grid gap-3 sm:grid-cols-3">
                                        {budgets.map((budget) => (
                                            <li
                                                key={budget.id}
                                                className="flex min-w-0 flex-col gap-1 rounded-2xl border bg-card p-4"
                                            >
                                                <h3 className="lab-label">
                                                    {budget.name}
                                                </h3>
                                                <p className="font-display text-2xl font-extrabold tabular-nums">
                                                    {budget.total}
                                                </p>
                                                {budget.verdict && (
                                                    <p
                                                        className={`text-sm tabular-nums ${budget.over ? 'font-semibold text-alarm' : 'text-lamp'}`}
                                                    >
                                                        {budget.over &&
                                                            'Warning: '}
                                                        {budget.verdict}
                                                    </p>
                                                )}
                                                {budget.leftOfIncome && (
                                                    <p className="text-sm text-muted-foreground tabular-nums">
                                                        Income minus budget:{' '}
                                                        {budget.leftOfIncome}
                                                    </p>
                                                )}
                                            </li>
                                        ))}
                                    </ul>
                                    <p className="text-sm text-muted-foreground tabular-nums">
                                        Spent a month in all spending
                                        categories: {spent}.
                                    </p>
                                </section>

                                <div>
                                    <Button type="submit" disabled={processing}>
                                        Save budgets
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

/** One category: its name, its tube, and an amount per level. */
function BudgetCard({
    line,
    budgets,
    errors,
}: {
    line: Line;
    budgets: BudgetSummary[];
    errors: Record<string, string>;
}) {
    const titleId = `budget-line-${line.categoryId}`;

    return (
        <li
            aria-labelledby={titleId}
            className="grid gap-x-7 gap-y-4 rounded-2xl border bg-card p-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)]"
        >
            <div className="flex min-w-0 flex-col gap-3">
                <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <h2
                        id={titleId}
                        className="font-display text-lg leading-tight font-extrabold"
                    >
                        {line.name}
                    </h2>
                    <GroupTag group={line.groupKey}>
                        {line.group}
                        {line.oneOff && ', one-off'}
                    </GroupTag>
                </div>
                <p className="flex flex-wrap justify-between gap-x-4 font-semibold">
                    <span className="font-normal text-muted-foreground">
                        Spent a month
                    </span>
                    <span className="tabular-nums">{line.spent}</span>
                </p>
                {line.tube && <TubeMeter tube={line.tube} />}
            </div>

            <div className="grid gap-3 min-[26rem]:grid-cols-3">
                {line.levels.map((level, index) => (
                    <AmountField
                        key={level.budgetId}
                        line={line}
                        level={level}
                        budget={budgets[index].name}
                        error={
                            errors[
                                `amounts.${level.budgetId}.${line.categoryId}`
                            ]
                        }
                    />
                ))}
            </div>
        </li>
    );
}

function AmountField({
    line,
    level,
    budget,
    error,
}: {
    line: Line;
    level: Level;
    budget: string;
    error?: string;
}) {
    const id = `amount-${level.budgetId}-${line.categoryId}`;
    const describedBy =
        [level.verdict && `${id}-verdict`, error && `${id}-error`]
            .filter(Boolean)
            .join(' ') || undefined;

    return (
        <div className="min-w-0">
            <label htmlFor={id} className="mb-1 block text-sm font-semibold">
                {budget}
                <span className="sr-only">
                    {' '}
                    budget for {line.name}, euros a month
                </span>
            </label>
            <Input
                id={id}
                name={`amounts[${level.budgetId}][${line.categoryId}]`}
                defaultValue={level.input}
                key={`${id}-${level.input}`}
                inputMode="decimal"
                autoComplete="off"
                aria-invalid={error ? true : undefined}
                aria-describedby={describedBy}
            />
            {level.verdict && (
                <span
                    id={`${id}-verdict`}
                    className={`mt-1 block text-xs tabular-nums ${level.over ? 'font-semibold text-alarm' : 'text-muted-foreground'}`}
                >
                    {level.over && 'Warning: '}
                    {level.verdict}
                </span>
            )}
            {error && (
                <span
                    id={`${id}-error`}
                    className="mt-1 block text-xs font-medium text-destructive"
                >
                    {error}
                </span>
            )}
        </div>
    );
}

Budgets.layout = {
    breadcrumbs: [
        {
            title: 'Budgets',
            href: BudgetController.index(),
        },
    ],
};
