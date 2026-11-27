import { Form, Head, Link } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import { CategoryFields } from '@/components/category-fields';
import { focusFirstError } from '@/components/form-field';
import { Button } from '@/components/ui/button';

type Props = {
    category: {
        id: number;
        name: string;
        group: string;
        isOneOff: boolean;
    };
    groups: { value: string; label: string }[];
    transactions: number;
    rules: number;
};

export default function EditCategory({
    category,
    groups,
    transactions,
    rules,
}: Props) {
    return (
        <>
            <Head title={`Edit ${category.name}`} />

            <div className="flex max-w-xl flex-col gap-8 p-4">
                <PageHeader
                    label="Evidence tags"
                    title={`Edit ${category.name}`}
                />

                <Form
                    {...CategoryController.update.form(category.id)}
                    onError={focusFirstError}
                    className="flex flex-col gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <CategoryFields
                                groups={groups}
                                errors={errors}
                                values={category}
                            />
                            <div className="flex flex-wrap items-center gap-4">
                                <Button type="submit" disabled={processing}>
                                    Save
                                </Button>
                                <Link
                                    href={CategoryController.index()}
                                    className="text-sm underline underline-offset-4"
                                >
                                    Cancel
                                </Link>
                            </div>
                        </>
                    )}
                </Form>

                <section
                    aria-labelledby="remove-heading"
                    className="flex flex-col gap-3 border-t pt-6"
                >
                    <h2 id="remove-heading" className="text-lg font-semibold">
                        Remove this category
                    </h2>
                    <p
                        id="remove-hint"
                        className="text-sm text-muted-foreground"
                    >
                        Its {rules === 1 ? '1 rule is' : `${rules} rules are`}{' '}
                        removed too, and its{' '}
                        {transactions === 1
                            ? '1 transaction becomes'
                            : `${transactions} transactions become`}{' '}
                        unsorted. This cannot be undone.
                    </p>
                    <Form {...CategoryController.destroy.form(category.id)}>
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing}
                                aria-describedby="remove-hint"
                            >
                                Remove {category.name}
                            </Button>
                        )}
                    </Form>
                </section>
            </div>
        </>
    );
}

EditCategory.layout = {
    breadcrumbs: [
        {
            title: 'Categories',
            href: CategoryController.index(),
        },
        {
            title: 'Edit',
            href: '#',
        },
    ],
};
