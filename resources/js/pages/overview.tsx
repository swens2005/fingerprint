import { Head, Link } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import ImportController from '@/actions/App/Http/Controllers/ImportController';
import ReportController from '@/actions/App/Http/Controllers/ReportController';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
import { overview } from '@/routes';

type Props = {
    transactions: number;
    unsorted: number;
    categories: number;
    rules: number;
    covers: string | null;
};

export default function Overview({
    transactions,
    unsorted,
    categories,
    rules,
    covers,
}: Props) {
    const link = 'underline underline-offset-4';

    return (
        <>
            <Head title="Overview" />

            <div className="flex max-w-prose flex-col gap-4 p-4">
                <PageHeader label="The desk" title="Overview" />

                {transactions === 0 ? (
                    <p>
                        Nothing has been imported yet.{' '}
                        <Link href={ImportController.index()} className={link}>
                            Import a bank export
                        </Link>{' '}
                        to start.
                    </p>
                ) : (
                    <ul className="flex list-disc flex-col gap-2 pl-5">
                        <li>
                            {transactions === 1
                                ? '1 transaction'
                                : `${transactions} transactions`}
                            , {covers}.
                        </li>
                        <li>
                            {unsorted === 0 ? (
                                'Every transaction has a category.'
                            ) : (
                                <Link
                                    href={TransactionController.index({
                                        query: { category: 'unsorted' },
                                    })}
                                    className={link}
                                >
                                    {unsorted === 1
                                        ? '1 transaction is unsorted'
                                        : `${unsorted} transactions are unsorted`}
                                </Link>
                            )}
                        </li>
                        <li>
                            {categories} categories and {rules} rules.
                        </li>
                        <li>
                            <Link
                                href={ReportController.index()}
                                className={link}
                            >
                                See the report
                            </Link>
                        </li>
                    </ul>
                )}
            </div>
        </>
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
