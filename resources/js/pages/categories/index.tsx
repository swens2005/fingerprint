import { Form, Head, Link } from '@inertiajs/react';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import { CategoryFields } from '@/components/category-fields';
import { focusFirstError } from '@/components/form-field';
import { Button } from '@/components/ui/button';

type CategoryRow = {
    id: number;
    name: string;
    group: string;
    groupLabel: string;
    isOneOff: boolean;
    transactions: number;
    rules: number;
};

type Props = {
    categories: CategoryRow[];
    groups: { value: string; label: string }[];
};

export default function Categories({ categories, groups }: Props) {
    return (
        <>
            <Head title="Categories" />

            <div className="flex flex-col gap-8 p-4">
                <div className="flex flex-col gap-2">
                    <h1 className="text-xl font-semibold">Categories</h1>
                    <p className="max-w-prose text-muted-foreground">
                        The lines of your budget. A one-off category (moving
                        house, a new couch) can be left out of reports.
                    </p>
                </div>

                {categories.length === 0 ? (
                    <p className="text-muted-foreground">
                        There are no categories yet.
                    </p>
                ) : (
                    <div
                        role="region"
                        aria-label="Categories, scrolls sideways"
                        tabIndex={0}
                        className="relative overflow-x-auto rounded-md border focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                    >
                        <table className="w-full text-left text-sm">
                            <thead className="border-b bg-muted/50">
                                <tr>
                                    <th scope="col" className="px-3 py-2">
                                        Category
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        Group
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2 text-right"
                                    >
                                        Transactions
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2 text-right"
                                    >
                                        Rules
                                    </th>
                                    <th scope="col" className="px-3 py-2">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {categories.map((category) => (
                                    <tr
                                        key={category.id}
                                        className="border-b last:border-0"
                                    >
                                        <th
                                            scope="row"
                                            className="px-3 py-2 font-medium"
                                        >
                                            {category.name}
                                            {category.isOneOff && (
                                                <span className="block font-normal text-muted-foreground">
                                                    One-off
                                                </span>
                                            )}
                                        </th>
                                        <td className="px-3 py-2">
                                            {category.groupLabel}
                                        </td>
                                        <td className="px-3 py-2 text-right tabular-nums">
                                            {category.transactions}
                                        </td>
                                        <td className="px-3 py-2 text-right tabular-nums">
                                            {category.rules}
                                        </td>
                                        <td className="px-3 py-2 text-right">
                                            <Link
                                                href={CategoryController.edit(
                                                    category.id,
                                                )}
                                                className="underline underline-offset-4"
                                            >
                                                Edit
                                                <span className="sr-only">
                                                    {' '}
                                                    {category.name}
                                                </span>
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <section
                    aria-labelledby="add-heading"
                    className="flex max-w-xl flex-col gap-4"
                >
                    <h2 id="add-heading" className="text-lg font-semibold">
                        Add a category
                    </h2>
                    <Form
                        {...CategoryController.store.form()}
                        resetOnSuccess
                        onError={focusFirstError}
                        className="flex flex-col gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <CategoryFields
                                    groups={groups}
                                    errors={errors}
                                />
                                <div>
                                    <Button type="submit" disabled={processing}>
                                        Add category
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </section>
            </div>
        </>
    );
}

Categories.layout = {
    breadcrumbs: [
        {
            title: 'Categories',
            href: CategoryController.index(),
        },
    ],
};
