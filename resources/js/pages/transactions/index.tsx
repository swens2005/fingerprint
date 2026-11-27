import { Form, Head, Link } from '@inertiajs/react';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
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
};

type Props = {
    search: string;
    transactions: TransactionRow[];
    total: number;
    from: number | null;
    to: number | null;
    previousUrl: string | null;
    nextUrl: string | null;
};

export default function Transactions({
    search,
    transactions,
    total,
    from,
    to,
    previousUrl,
    nextUrl,
}: Props) {
    return (
        <>
            <Head title="Transactions" />

            <div className="flex flex-col gap-6 p-4">
                <h1 className="text-xl font-semibold">Transactions</h1>

                <Form
                    {...TransactionController.index.form()}
                    className="flex max-w-xl flex-wrap items-end gap-3"
                >
                    <div className="grid min-w-0 flex-1 gap-2">
                        <Label htmlFor="q">Search name or note</Label>
                        <Input
                            id="q"
                            name="q"
                            type="search"
                            defaultValue={search}
                            maxLength={100}
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        Search
                    </Button>
                </Form>

                <p role="status" className="text-sm text-muted-foreground">
                    {total === 0
                        ? search === ''
                            ? 'Nothing has been imported yet.'
                            : 'No transactions match.'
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
                                </tr>
                            </thead>
                            <tbody>
                                {transactions.map((row) => (
                                    <tr
                                        key={row.id}
                                        className="border-b last:border-0"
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

Transactions.layout = {
    breadcrumbs: [
        {
            title: 'Transactions',
            href: TransactionController.index(),
        },
    ],
};
