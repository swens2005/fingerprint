import { Form, Head, Link } from '@inertiajs/react';
import { GroupTag } from '@/components/group-tag';
import { PageHeader } from '@/components/page-header';
import ReportController from '@/actions/App/Http/Controllers/ReportController';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
import { PeriodFields } from '@/components/period-fields';
import { Button } from '@/components/ui/button';

type Row = {
    id: number | null;
    name: string;
    oneOff: boolean;
    cells: string[];
    total: string;
    average: string;
};

type Props = {
    from: string;
    to: string;
    periodLabel: string;
    withOneOff: boolean;
    months: { key: string; label: string }[];
    sections: { group: string; label: string; rows: Row[]; totals: Row }[];
    unsorted: Row | null;
    income: Row;
    spending: Row;
    net: Row;
    leftOut: string | null;
};

export default function Reports({
    from,
    to,
    periodLabel,
    withOneOff,
    months,
    sections,
    unsorted,
    income,
    spending,
    net,
    leftOut,
}: Props) {
    const empty = sections.length === 0 && unsorted === null;

    return (
        <>
            <Head title="Report" />

            <div className="flex flex-col gap-6 p-4">
                <PageHeader label="Case file" title="Report">
                    <p className="max-w-prose">
                        Money per category per month. Spending has a minus sign.
                        Refunds are counted in the category of the purchase.
                    </p>
                </PageHeader>

                <Form
                    {...ReportController.index.form()}
                    className="flex max-w-3xl flex-wrap items-end gap-4"
                >
                    <PeriodFields from={from} to={to} />
                    <div className="flex items-center gap-2 pb-2">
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
                        Show
                    </Button>
                </Form>

                <p role="status" className="text-sm text-muted-foreground">
                    {empty
                        ? `No transactions in ${periodLabel}.`
                        : `Showing ${periodLabel}.`}
                    {leftOut && ` One-off categories are left out: ${leftOut}.`}
                </p>

                {!empty && (
                    <section
                        aria-labelledby="case-file-title"
                        className="case-file flex min-w-0 flex-col gap-3"
                    >
                        <h2
                            id="case-file-title"
                            className="font-display text-xl leading-tight font-extrabold first-letter:uppercase"
                        >
                            {periodLabel}
                        </h2>
                        <div
                            role="region"
                            aria-label="Report, scrolls sideways"
                            tabIndex={0}
                            className="relative overflow-x-auto"
                        >
                            <table className="w-full text-left text-sm">
                                <caption className="sr-only">
                                    Money per category per month, {periodLabel}
                                </caption>
                                <thead className="border-b text-xs tracking-widest text-ink-soft uppercase">
                                    <tr>
                                        <th scope="col" className="px-3 py-2">
                                            Category
                                        </th>
                                        {months.map((month) => (
                                            <th
                                                key={month.key}
                                                scope="col"
                                                className="px-3 py-2 text-right whitespace-nowrap"
                                            >
                                                {month.label}
                                            </th>
                                        ))}
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right"
                                        >
                                            Total
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right whitespace-nowrap"
                                        >
                                            Per month
                                        </th>
                                    </tr>
                                </thead>
                                {sections.map((section) => (
                                    <tbody
                                        key={section.group}
                                        className="border-b"
                                    >
                                        <tr>
                                            <th
                                                scope="colgroup"
                                                colSpan={months.length + 3}
                                                className="border-b-2 border-ink! px-3 pt-4 pb-2"
                                            >
                                                <GroupTag group={section.group}>
                                                    {section.label}
                                                </GroupTag>
                                            </th>
                                        </tr>
                                        {section.rows.map((row) => (
                                            <ReportRow
                                                key={row.id}
                                                row={row}
                                                link={
                                                    row.id === null
                                                        ? undefined
                                                        : String(row.id)
                                                }
                                            />
                                        ))}
                                        {section.rows.length > 1 && (
                                            <ReportRow
                                                row={section.totals}
                                                strong
                                            />
                                        )}
                                    </tbody>
                                ))}
                                <tbody>
                                    {unsorted && (
                                        <ReportRow
                                            row={unsorted}
                                            link="unsorted"
                                        />
                                    )}
                                    <ReportRow row={income} strong />
                                    <ReportRow row={spending} strong />
                                    <ReportRow row={net} strong />
                                </tbody>
                            </table>
                        </div>
                    </section>
                )}
            </div>
        </>
    );
}

function ReportRow({
    row,
    strong = false,
    link,
}: {
    row: Row;
    strong?: boolean;
    link?: string;
}) {
    return (
        <tr
            className={
                strong
                    ? 'border-t bg-ink/5 font-semibold'
                    : 'border-t first:border-0'
            }
        >
            <th
                scope="row"
                className={`px-3 py-2 ${strong ? 'font-semibold' : 'font-normal'}`}
            >
                {link ? (
                    <Link
                        href={TransactionController.index({
                            query: { category: link },
                        })}
                        className="underline underline-offset-4"
                    >
                        {row.name}
                    </Link>
                ) : (
                    row.name
                )}
                {row.oneOff && (
                    <span className="text-ink-soft"> (one-off)</span>
                )}
            </th>
            {row.cells.map((cell, index) => (
                <td
                    key={index}
                    className="px-3 py-2 text-right whitespace-nowrap tabular-nums"
                >
                    {cell}
                </td>
            ))}
            <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                {row.total}
            </td>
            <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                {row.average}
            </td>
        </tr>
    );
}

Reports.layout = {
    breadcrumbs: [
        {
            title: 'Report',
            href: ReportController.index(),
        },
    ],
};
