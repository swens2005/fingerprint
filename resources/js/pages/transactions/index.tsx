import { Form, Head, Link } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import RuleController from '@/actions/App/Http/Controllers/RuleController';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
import { focusById, selectClassName } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type TransactionRow = {
    id: number;
    date: string;
    isoDate: string;
    counterparty: string;
    memo: string;
    kind: string;
    amount: string;
    direction: 'in' | 'out';
    categoryId: number | null;
    category: string | null;
    byHand: boolean;
};

type Props = {
    search: string;
    filter: string;
    transactions: TransactionRow[];
    total: number;
    from: number | null;
    to: number | null;
    previousUrl: string | null;
    nextUrl: string | null;
    unsorted: number;
    categories: { id: number; name: string }[];
};

export default function Transactions({
    search,
    filter,
    transactions,
    total,
    from,
    to,
    previousUrl,
    nextUrl,
    unsorted,
    categories,
}: Props) {
    const filtered = search !== '' || filter !== '';

    return (
        <>
            <Head title="Transactions" />

            <div className="flex flex-col gap-6 p-4">
                <PageHeader label="The evidence" title="Transactions">
                    {unsorted > 0 && filter !== 'unsorted' && (
                        <p>
                            <Link
                                href={TransactionController.index({
                                    query: { category: 'unsorted' },
                                })}
                                className="underline underline-offset-4"
                            >
                                {unsorted === 1
                                    ? '1 transaction is unsorted'
                                    : `${unsorted} transactions are unsorted`}
                            </Link>
                        </p>
                    )}
                </PageHeader>

                <Form
                    {...TransactionController.index.form()}
                    className="flex max-w-3xl flex-wrap items-end gap-3"
                >
                    <div className="grid min-w-40 flex-1 gap-2">
                        <Label htmlFor="q">Search name or note</Label>
                        <Input
                            id="q"
                            name="q"
                            type="search"
                            defaultValue={search}
                            maxLength={100}
                        />
                    </div>
                    <div className="grid min-w-40 flex-1 gap-2">
                        <Label htmlFor="category">Show</Label>
                        <select
                            id="category"
                            name="category"
                            defaultValue={filter}
                            className={selectClassName}
                        >
                            <option value="">Everything</option>
                            <option value="unsorted">Unsorted</option>
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <Button type="submit" variant="secondary">
                        Show
                    </Button>
                </Form>

                <p
                    id="list-status"
                    role="status"
                    tabIndex={-1}
                    className="text-sm text-muted-foreground"
                >
                    {total === 0
                        ? filtered
                            ? 'No transactions match.'
                            : 'Nothing has been imported yet.'
                        : `Showing ${from} to ${to} of ${total}.`}
                </p>

                {transactions.length > 0 && (
                    <div
                        role="region"
                        aria-label="Transactions, scrolls sideways"
                        tabIndex={0}
                        className="relative overflow-x-auto rounded-md border focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                    >
                        <table className="w-full text-left text-sm">
                            <thead className="border-b bg-muted/50">
                                <tr>
                                    <th scope="col" className="px-3 py-2">
                                        Date
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Name
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Note
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2 text-right"
                                    >
                                        Amount
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Category
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {transactions.map((row) => (
                                    <tr
                                        key={row.id}
                                        className="border-b align-top last:border-0"
                                    >
                                        <td className="px-3 py-2 whitespace-nowrap">
                                            <time dateTime={row.isoDate}>
                                                {row.date}
                                            </time>
                                        </td>
                                        <th
                                            scope="row"
                                            className="px-3 py-2 font-medium"
                                        >
                                            {row.counterparty || '(no name)'}
                                            <span className="block font-normal text-muted-foreground">
                                                {row.kind}
                                            </span>
                                        </th>
                                        <td className="px-3 py-2 break-words">
                                            {row.memo}
                                        </td>
                                        <td className="px-3 py-2 text-right whitespace-nowrap tabular-nums">
                                            {row.amount}
                                            <span className="sr-only">
                                                {row.direction === 'out'
                                                    ? ' out'
                                                    : ' in'}
                                            </span>
                                        </td>
                                        <td className="px-3 py-2">
                                            <CategoryCell
                                                row={row}
                                                categories={categories}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {(previousUrl || nextUrl) && (
                    <nav aria-label="Pages" className="flex gap-3">
                        {previousUrl ? (
                            <Button asChild variant="outline">
                                <Link href={previousUrl}>Newer</Link>
                            </Button>
                        ) : (
                            <Button variant="outline" disabled>
                                Newer
                            </Button>
                        )}
                        {nextUrl ? (
                            <Button asChild variant="outline">
                                <Link href={nextUrl}>Older</Link>
                            </Button>
                        ) : (
                            <Button variant="outline" disabled>
                                Older
                            </Button>
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

function CategoryCell({
    row,
    categories,
}: {
    row: TransactionRow;
    categories: { id: number; name: string }[];
}) {
    const selectId = `category-${row.id}`;
    const what = `${row.counterparty || 'transaction'}, ${row.date}`;

    return (
        <div className="flex min-w-52 flex-col gap-1">
            <Form
                {...TransactionController.categorize.form(row.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => focusById(selectId, 'list-status')}
                className="flex items-center gap-2"
            >
                {({ processing }) => (
                    <>
                        <label htmlFor={selectId} className="sr-only">
                            Category for {what}
                        </label>
                        <select
                            id={selectId}
                            name="category_id"
                            key={`${row.id}-${row.categoryId ?? 'none'}`}
                            defaultValue={row.categoryId ?? ''}
                            className={selectClassName}
                        >
                            <option value="">
                                {row.byHand
                                    ? 'Let the rules decide'
                                    : 'Unsorted'}
                            </option>
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </select>
                        <Button
                            type="submit"
                            variant="outline"
                            size="sm"
                            disabled={processing}
                        >
                            Set
                            <span className="sr-only">
                                {' '}
                                category for {what}
                            </span>
                        </Button>
                    </>
                )}
            </Form>
            <p className="text-xs text-muted-foreground">
                {row.byHand
                    ? 'Set by hand. '
                    : row.category
                      ? 'Set by a rule. '
                      : ''}
                <Link
                    href={RuleController.index({ query: { from: row.id } })}
                    className="underline underline-offset-4"
                >
                    Make a rule
                    <span className="sr-only"> from {what}</span>
                </Link>
            </p>
        </div>
    );
}

Transactions.layout = {
    breadcrumbs: [
        {
            title: 'Transactions',
            href: TransactionController.index(),
        },
    ],
};
