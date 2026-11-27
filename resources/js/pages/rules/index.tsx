import { Form, Head, Link } from '@inertiajs/react';
import RuleController from '@/actions/App/Http/Controllers/RuleController';
import { focusById, focusFirstError } from '@/components/form-field';
import { RuleFields } from '@/components/rule-fields';
import { Button } from '@/components/ui/button';

type RuleRow = {
    id: number;
    matchText: string;
    categoryId: number;
    category: string;
    matches: number;
};

type Props = {
    rules: RuleRow[];
    categories: { id: number; name: string }[];
    start: { matchText: string; categoryId: number | null };
};

export default function Rules({ rules, categories, start }: Props) {
    return (
        <>
            <Head title="Rules" />

            <div className="flex flex-col gap-8 p-4">
                <div className="flex flex-col gap-2">
                    <h1 className="text-xl font-semibold">Rules</h1>
                    <p className="max-w-prose text-muted-foreground">
                        A rule sorts every transaction whose name or note
                        contains its text. Rules are tried from the top; the
                        first one that fits wins. Transactions you sorted by
                        hand are left alone.
                    </p>
                </div>

                <section
                    aria-labelledby="add-heading"
                    className="flex max-w-xl flex-col gap-4"
                >
                    <h2 id="add-heading" className="text-lg font-semibold">
                        Add a rule
                    </h2>
                    {categories.length === 0 ? (
                        <p className="text-muted-foreground">
                            Add a category first.
                        </p>
                    ) : (
                        <Form
                            {...RuleController.store.form()}
                            resetOnSuccess
                            onError={focusFirstError}
                            className="flex flex-col gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <RuleFields
                                        key={`${start.matchText}-${start.categoryId}`}
                                        categories={categories}
                                        errors={errors}
                                        values={start}
                                    />
                                    <div>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Add rule
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    )}
                </section>

                <section
                    aria-labelledby="rules-heading"
                    className="flex flex-col gap-3"
                >
                    <h2
                        id="rules-heading"
                        tabIndex={-1}
                        className="text-lg font-semibold"
                    >
                        {rules.length === 1
                            ? '1 rule'
                            : `${rules.length} rules`}
                    </h2>

                    {rules.length > 0 && (
                        <div
                            role="region"
                            aria-label="Rules, scrolls sideways"
                            tabIndex={0}
                            className="relative overflow-x-auto rounded-md border focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                        >
                            <table className="w-full text-left text-sm">
                                <thead className="border-b bg-muted/50">
                                    <tr>
                                        <th scope="col" className="px-3 py-2">
                                            Order
                                        </th>
                                        <th scope="col" className="px-3 py-2">
                                            Text
                                        </th>
                                        <th scope="col" className="px-3 py-2">
                                            Category
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right"
                                        >
                                            Sorted by it
                                        </th>
                                        <th scope="col" className="px-3 py-2">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {rules.map((rule, index) => (
                                        <tr
                                            key={rule.id}
                                            className="border-b last:border-0"
                                        >
                                            <td className="px-3 py-2 tabular-nums">
                                                {index + 1}
                                            </td>
                                            <th
                                                scope="row"
                                                className="px-3 py-2 font-mono font-medium break-all"
                                            >
                                                {rule.matchText}
                                            </th>
                                            <td className="px-3 py-2">
                                                {rule.category}
                                            </td>
                                            <td className="px-3 py-2 text-right tabular-nums">
                                                {rule.matches}
                                            </td>
                                            <td className="px-3 py-2">
                                                <div className="flex items-center justify-end gap-2">
                                                    <MoveButton
                                                        rule={rule}
                                                        direction="up"
                                                        disabled={index === 0}
                                                    />
                                                    <MoveButton
                                                        rule={rule}
                                                        direction="down"
                                                        disabled={
                                                            index ===
                                                            rules.length - 1
                                                        }
                                                    />
                                                    <Link
                                                        href={RuleController.edit(
                                                            rule.id,
                                                        )}
                                                        className="underline underline-offset-4"
                                                    >
                                                        Edit
                                                        <span className="sr-only">
                                                            {' '}
                                                            rule{' '}
                                                            {rule.matchText}
                                                        </span>
                                                    </Link>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

function MoveButton({
    rule,
    direction,
    disabled,
}: {
    rule: RuleRow;
    direction: 'up' | 'down';
    disabled: boolean;
}) {
    const id = `move-${direction}-${rule.id}`;

    return (
        <Form
            {...RuleController.move.form(rule.id)}
            options={{ preserveScroll: true }}
            onSuccess={() => focusById(id, 'rules-heading')}
        >
            {({ processing }) => (
                <>
                    <input type="hidden" name="direction" value={direction} />
                    <Button
                        id={id}
                        type="submit"
                        variant="outline"
                        size="sm"
                        disabled={disabled || processing}
                    >
                        {direction === 'up' ? 'Up' : 'Down'}
                        <span className="sr-only">: rule {rule.matchText}</span>
                    </Button>
                </>
            )}
        </Form>
    );
}

Rules.layout = {
    breadcrumbs: [
        {
            title: 'Rules',
            href: RuleController.index(),
        },
    ],
};
