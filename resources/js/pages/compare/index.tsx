import { Form, Head, Link } from '@inertiajs/react';
import CompareController from '@/actions/App/Http/Controllers/CompareController';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
import { PeriodFields } from '@/components/period-fields';
import { Button } from '@/components/ui/button';

type PeriodChoice = { from: string; to: string; label: string };

type Line = {
    id: number | null;
    name: string;
    group: string;
    oneOff: boolean;
    first: string;
    second: string;
    difference: string;
    status: string | null;
};

type Totals = { first: string; second: string; difference: string };

type Props = {
    first: PeriodChoice;
    second: PeriodChoice;
    withOneOff: boolean;
    spending: Line[];
    income: Line[];
    spendingTotals: Totals;
    incomeTotals: Totals;
};

export default function Compare({
    first,
    second,
    withOneOff,
    spending,
    income,
    spendingTotals,
    incomeTotals,
}: Props) {
    const empty = spending.length === 0 && income.length === 0;

    return (
        <>
            <Head title="Compare" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-col gap-2">
                    <h1 className="text-xl font-semibold">Compare</h1>
                    <p className="max-w-prose text-muted-foreground">
                        Two periods next to each other: the monthly average per
                        category, and what changed. The largest change comes
                        first.
                    </p>
                </div>

                <Form
                    {...CompareController.index.form()}
                    className="flex max-w-3xl flex-col gap-4"
                >
                    <fieldset className="flex flex-wrap items-end gap-4">
                        <legend className="mb-2 text-sm font-semibold">
                            First period
                        </legend>
                        <PeriodFields from={first.from} to={first.to} />
                    </fieldset>
                    <fieldset className="flex flex-wrap items-end gap-4">
                        <legend className="mb-2 text-sm font-semibold">
                            Second period
                        </legend>
                        <PeriodFields
                            from={second.from}
                            to={second.to}
                            suffix="2"
                        />
                    </fieldset>
                    <div className="flex flex-wrap items-center gap-4">
                        <div className="flex items-center gap-2">
                            <input type="hidden" name="one_off" value="0" />
                            <input
                                id="one_off"
                                type="checkbox"
                                name="one_off"
                                value="1"
                                defaultChecked={withOneOff}
                                className="size-4 rounded border-input accent-primary"
                            />
                            <label htmlFor="one_off" className="text-sm">
                                Include one-off categories
                            </label>
                        </div>
                        <Button type="submit" variant="secondary">
                            Compare
                        </Button>
                    </div>
                </Form>

                <p role="status" className="max-w-prose text-sm">
                    {empty
                        ? `No transactions in ${first.label} or ${second.label}.`
                        : `Spending went from ${spendingTotals.first} a month (${first.label}) to ${spendingTotals.second} a month (${second.label}): ${lower(spendingTotals.difference)}. Income: ${lower(incomeTotals.difference)}.`}
                    {!withOneOff && ' One-off categories are left out.'}
                </p>

                <Section
                    id="spending"
                    title="Spending"
                    lines={spending}
                    totals={spendingTotals}
                    first={first.label}
                    second={second.label}
                />
                <Section
                    id="income"
                    title="Income"
                    lines={income}
                    totals={incomeTotals}
                    first={first.label}
                    second={second.label}
                />
            </div>
        </>
    );
}

/** "No change" reads better as "no change" in the middle of a sentence. */
function lower(text: string): string {
    return text === 'No change' ? 'no change' : text;
}

function Section({
    id,
    title,
    lines,
    totals,
    first,
    second,
}: {
    id: string;
    title: string;
    lines: Line[];
    totals: Totals;
    first: string;
    second: string;
}) {
    if (lines.length === 0) {
        return null;
    }

    const headingId = `${id}-heading`;

    return (
        <section aria-labelledby={headingId} className="flex flex-col gap-2">
            <h2 id={headingId} className="text-lg font-semibold">
                {title}
            </h2>

            <div
                role="region"
                aria-label={`${title}, scrolls sideways`}
                tabIndex={0}
                className="relative overflow-x-auto rounded-md border focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
            >
                <table className="w-full text-left text-sm">
                    <caption className="sr-only">
                        {title} a month per category in {first} and in {second},
                        largest change first
                    </caption>
                    <thead className="border-b bg-muted/50">
                        <tr>
                            <th scope="col" className="px-3 py-2">
                                Category
                            </th>
                            <th
                                scope="col"
                                className="px-3 py-2 text-right whitespace-nowrap"
                            >
                                {first}
                            </th>
                            <th
                                scope="col"
                                className="px-3 py-2 text-right whitespace-nowrap"
                            >
                                {second}
                            </th>
                            <th scope="col" className="px-3 py-2">
                                Change
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {lines.map((line) => (
                            <tr
                                key={line.id ?? 'unsorted'}
                                className="border-b align-top"
                            >
                                <th
                                    scope="row"
                                    className="px-3 py-2 font-medium"
                                >
                                    <Link
                                        href={TransactionController.index({
                                            query: {
                                                category:
                                                    line.id === null
                                                        ? 'unsorted'
                                                        : String(line.id),
                                            },
                                        })}
                                        className="underline underline-offset-4"
                                    >
                                        {line.name}
                                    </Link>
                                    <span className="block font-normal text-muted-foreground">
                                        {line.group}
                                        {line.oneOff && ', one-off'}
                                    </span>
                                </th>
                                <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                                    {line.first}
                                </td>
                                <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                                    {line.second}
                                </td>
                                <td className="px-3 py-2">
                                    {line.difference}
                                    {line.status && (
                                        <span className="block font-semibold">
                                            {line.status}
                                        </span>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                    <tfoot className="bg-muted/30 font-semibold">
                        <tr className="align-top">
                            <th scope="row" className="px-3 py-2">
                                Total a month
                            </th>
                            <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                                {totals.first}
                            </td>
                            <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                                {totals.second}
                            </td>
                            <td className="px-3 py-2">{totals.difference}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    );
}

Compare.layout = {
    breadcrumbs: [
        {
            title: 'Compare',
            href: CompareController.index(),
        },
    ],
};
