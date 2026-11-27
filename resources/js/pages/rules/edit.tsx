import { Form, Head, Link } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import RuleController from '@/actions/App/Http/Controllers/RuleController';
import { focusFirstError } from '@/components/form-field';
import { RuleFields } from '@/components/rule-fields';
import { Button } from '@/components/ui/button';

type Props = {
    rule: { id: number; matchText: string; categoryId: number };
    categories: { id: number; name: string }[];
    reach: number;
};

export default function EditRule({ rule, categories, reach }: Props) {
    return (
        <>
            <Head title="Edit rule" />

            <div className="flex max-w-xl flex-col gap-8 p-4">
                <PageHeader label="Known prints" title="Edit rule">
                    <p className="text-muted-foreground">
                        This text is found in{' '}
                        {reach === 1
                            ? '1 transaction'
                            : `${reach} transactions`}
                        . An earlier rule may sort some of them first.
                    </p>
                </PageHeader>

                <Form
                    {...RuleController.update.form(rule.id)}
                    onError={focusFirstError}
                    className="flex flex-col gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <RuleFields
                                categories={categories}
                                errors={errors}
                                values={rule}
                            />
                            <div className="flex flex-wrap items-center gap-4">
                                <Button type="submit" disabled={processing}>
                                    Save
                                </Button>
                                <Link
                                    href={RuleController.index()}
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
                        Remove this rule
                    </h2>
                    <p
                        id="remove-hint"
                        className="text-sm text-muted-foreground"
                    >
                        The transactions it sorted go to the next rule that
                        fits, or become unsorted.
                    </p>
                    <Form {...RuleController.destroy.form(rule.id)}>
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing}
                                aria-describedby="remove-hint"
                            >
                                Remove rule
                            </Button>
                        )}
                    </Form>
                </section>
            </div>
        </>
    );
}

EditRule.layout = {
    breadcrumbs: [
        {
            title: 'Rules',
            href: RuleController.index(),
        },
        {
            title: 'Edit',
            href: '#',
        },
    ],
};
