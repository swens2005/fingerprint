import { Form, Head } from '@inertiajs/react';
import BudgetController from '@/actions/App/Http/Controllers/BudgetController';
import { focusFirstError } from '@/components/form-field';
import { PeriodFields } from '@/components/period-fields';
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
    oneOff: boolean;
    spent: string;
    levels: Level[];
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
                <div className="flex flex-col gap-2">
                    <h1 className="text-xl font-semibold">Budgets</h1>
                    <p className="max-w-prose text-muted-foreground">
                        Three levels, each with an amount a month per category.
                        "Spent" is the monthly average over the months you
                        choose. Leave a field empty to set no amount.
                    </p>
                </div>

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
                        className="flex flex-col gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div
                                    role="region"
                                    aria-label="Budgets, scrolls sideways"
                                    tabIndex={0}
                                    className="relative overflow-x-auto rounded-md border focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                                >
                                    <table className="w-full text-left text-sm">
                                        <caption className="sr-only">
                                            Budget a month per category, next to
                                            what was spent
                                        </caption>
                                        <thead className="border-b bg-muted/50">
                                            <tr>
                                                <th
                                                    scope="col"
                                                    className="px-3 py-2"
                                                >
                                                    Category
                                                </th>
                                                <th
                                                    scope="col"
                                                    className="px-3 py-2 text-right"
                                                >
                                                    Spent
                                                </th>
                                                {budgets.map((budget) => (
                                                    <th
                                                        key={budget.id}
                                                        scope="col"
                                                        className="px-3 py-2"
                                                    >
                                                        {budget.name}
                                                    </th>
                                                ))}
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {lines.map((line) => (
                                                <tr
                                                    key={line.categoryId}
                                                    className="border-b align-top"
                                                >
                                                    <th
                                                        scope="row"
                                                        className="px-3 py-2 font-medium"
                                                    >
                                                        {line.name}
                                                        <span className="block font-normal text-muted-foreground">
                                                            {line.group}
                                                            {line.oneOff &&
                                                                ', one-off'}
                                                        </span>
                                                    </th>
                                                    <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                                                        {line.spent}
                                                    </td>
                                                    {line.levels.map(
                                                        (level, index) => (
                                                            <AmountCell
                                                                key={
                                                                    level.budgetId
                                                                }
                                                                line={line}
                                                                level={level}
                                                                budget={
                                                                    budgets[
                                                                        index
                                                                    ].name
                                                                }
                                                                error={
                                                                    errors[
                                                                        `amounts.${level.budgetId}.${line.categoryId}`
                                                                    ]
                                                                }
                                                            />
                                                        ),
                                                    )}
                                                </tr>
                                            ))}
                                        </tbody>
                                        <tfoot className="bg-muted/30 font-semibold">
                                            <tr className="align-top">
                                                <th
                                                    scope="row"
                                                    className="px-3 py-2"
                                                >
                                                    Total a month
                                                </th>
                                                <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                                                    {spent}
                                                </td>
                                                {budgets.map((budget) => (
                                                    <td
                                                        key={budget.id}
                                                        className="px-3 py-2"
                                                    >
                                                        <span className="tabular-nums">
                                                            {budget.total}
                                                        </span>
                                                        {budget.verdict && (
                                                            <span
                                                                className={`block text-xs font-normal ${budget.over ? 'font-semibold' : 'text-muted-foreground'}`}
                                                            >
                                                                {budget.over &&
                                                                    'Warning: '}
                                                                {budget.verdict}
                                                            </span>
                                                        )}
                                                        {budget.leftOfIncome && (
                                                            <span className="block text-xs font-normal text-muted-foreground">
                                                                Income minus
                                                                budget:{' '}
                                                                {
                                                                    budget.leftOfIncome
                                                                }
                                                            </span>
                                                        )}
                                                    </td>
                                                ))}
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>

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

function AmountCell({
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
        <td className="px-3 py-2">
            <label htmlFor={id} className="sr-only">
                {budget} budget for {line.name}, euros a month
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
                className="w-28"
            />
            {level.verdict && (
                <span
                    id={`${id}-verdict`}
                    className={`mt-1 block text-xs ${level.over ? 'font-semibold' : 'text-muted-foreground'}`}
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
        </td>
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
