import { Form, Head, Link } from '@inertiajs/react';
import RecurringController from '@/actions/App/Http/Controllers/RecurringController';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
import { focusById } from '@/components/form-field';
import { Button } from '@/components/ui/button';

type Row = {
    id: number;
    name: string;
    amount: string;
    aMonth: string;
    direction: 'in' | 'out';
    interval: string;
    times: number;
    category: string | null;
    last: string;
    lastIso: string;
    next: string;
    nextIso: string;
    late: boolean;
};

type Props = {
    asOf: string | null;
    spending: Row[];
    income: Row[];
    transfers: Row[];
    hidden: Row[];
    spendingAMonth: string;
    incomeAMonth: string;
};

export default function Recurring({
    asOf,
    spending,
    income,
    transfers,
    hidden,
    spendingAMonth,
    incomeAMonth,
}: Props) {
    const found =
        spending.length + income.length + transfers.length + hidden.length;

    return (
        <>
            <Head title="Recurring" />

            <div className="flex flex-col gap-6 p-4">
                <div className="flex flex-col gap-2">
                    <h1 className="text-xl font-semibold">Recurring</h1>
                    <p className="max-w-prose text-muted-foreground">
                        Payments that come back: the same name, about the same
                        amount, at a steady interval. The list is worked out
                        again after every import.
                    </p>
                </div>

                <p
                    id="recurring-status"
                    role="status"
                    tabIndex={-1}
                    className="max-w-prose text-sm"
                >
                    {asOf === null
                        ? 'Nothing has been imported yet.'
                        : found === 0
                          ? `No recurring payments found up to ${asOf}, the last imported day.`
                          : `Recurring spending adds up to ${spendingAMonth} a month, recurring income to ${incomeAMonth} a month. Worked out up to ${asOf}, the last imported day. Hidden and stopped payments are not counted.`}
                </p>

                <Section id="spending" title="Going out" rows={spending} hide />
                <Section id="income" title="Coming in" rows={income} hide />
                <Section
                    id="transfers"
                    title="Transfers between own accounts"
                    note="Not counted as spending or income."
                    rows={transfers}
                    hide
                />
                <Section
                    id="hidden"
                    title="Hidden"
                    note="Left out of the lists and totals above."
                    rows={hidden}
                    hide={false}
                />
            </div>
        </>
    );
}

function Section({
    id,
    title,
    note,
    rows,
    hide,
}: {
    id: string;
    title: string;
    note?: string;
    rows: Row[];
    hide: boolean;
}) {
    if (rows.length === 0) {
        return null;
    }

    const headingId = `${id}-heading`;

    return (
        <section aria-labelledby={headingId} className="flex flex-col gap-2">
            <h2 id={headingId} className="text-lg font-semibold">
                {title}
            </h2>
            {note && <p className="text-sm text-muted-foreground">{note}</p>}

            <div
                role="region"
                aria-label={`${title}, scrolls sideways`}
                tabIndex={0}
                className="relative overflow-x-auto rounded-md border focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
            >
                <table className="w-full text-left text-sm">
                    <caption className="sr-only">
                        {title}: recurring payments, soonest expected first
                    </caption>
                    <thead className="border-b bg-muted/50">
                        <tr>
                            <th scope="col" className="px-3 py-2">
                                Name
                            </th>
                            <th scope="col" className="px-3 py-2 text-right">
                                Usual amount
                            </th>
                            <th scope="col" className="px-3 py-2">
                                Interval
                            </th>
                            <th scope="col" className="px-3 py-2 text-right">
                                A month
                            </th>
                            <th scope="col" className="px-3 py-2">
                                Last
                            </th>
                            <th scope="col" className="px-3 py-2">
                                Next expected
                            </th>
                            <th scope="col" className="px-3 py-2">
                                <span className="sr-only">Hide or show</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((row, index) => (
                            <tr
                                key={row.id}
                                className="border-b align-top last:border-0"
                            >
                                <th
                                    scope="row"
                                    className="px-3 py-2 font-medium"
                                >
                                    <Link
                                        href={TransactionController.index({
                                            query: { q: row.name },
                                        })}
                                        className="underline underline-offset-4"
                                    >
                                        {row.name}
                                    </Link>
                                    <span className="block font-normal text-muted-foreground">
                                        {row.category ?? 'Unsorted'}
                                    </span>
                                </th>
                                <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                                    {row.amount}
                                    <span className="sr-only">
                                        {row.direction === 'out'
                                            ? ' out'
                                            : ' in'}
                                    </span>
                                </td>
                                <td className="px-3 py-2">
                                    {row.interval}
                                    <span className="block text-muted-foreground">
                                        Seen {row.times} times
                                    </span>
                                </td>
                                <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                                    {row.aMonth}
                                </td>
                                <td className="px-3 py-2 whitespace-nowrap">
                                    <time dateTime={row.lastIso}>
                                        {row.last}
                                    </time>
                                </td>
                                <td className="px-3 py-2 whitespace-nowrap">
                                    <time dateTime={row.nextIso}>
                                        {row.next}
                                    </time>
                                    {row.late && (
                                        <span className="block font-semibold">
                                            Stopped or late
                                        </span>
                                    )}
                                </td>
                                <td className="px-3 py-2">
                                    <Form
                                        {...RecurringController.update.form(
                                            row.id,
                                        )}
                                        options={{ preserveScroll: true }}
                                        onSuccess={() =>
                                            // The row is gone: go to the one
                                            // that took its place, or to the
                                            // summary.
                                            focusById(
                                                `${id}-toggle-${index}`,
                                                'recurring-status',
                                            )
                                        }
                                    >
                                        {({ processing }) => (
                                            <>
                                                <input
                                                    type="hidden"
                                                    name="hidden"
                                                    value={hide ? '1' : '0'}
                                                />
                                                <Button
                                                    id={`${id}-toggle-${index}`}
                                                    type="submit"
                                                    variant="outline"
                                                    size="sm"
                                                    disabled={processing}
                                                >
                                                    {hide ? 'Hide' : 'Show'}
                                                    <span className="sr-only">
                                                        {' '}
                                                        {row.name}, {row.amount}
                                                    </span>
                                                </Button>
                                            </>
                                        )}
                                    </Form>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}

Recurring.layout = {
    breadcrumbs: [
        {
            title: 'Recurring',
            href: RecurringController.index(),
        },
    ],
};
