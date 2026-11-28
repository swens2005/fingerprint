import { Form, Head, usePage } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import ImportController from '@/actions/App/Http/Controllers/ImportController';
import { FormField, focusFirstError } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

type ImportRow = {
    id: number;
    fileName: string;
    account: string;
    importedOn: string;
    period: string;
    rows: number;
    new: number;
    duplicates: number;
};

type Props = {
    imports: ImportRow[];
};

export default function Imports({ imports }: Props) {
    const { demo } = usePage().props;

    return (
        <>
            <Head title="Import" />

            <div className="flex flex-col gap-8 p-4">
                <PageHeader label="New evidence" title="Import">
                    <p className="max-w-prose">
                        Add a bank export. Transactions that are already here
                        are skipped, so files may overlap.
                    </p>
                </PageHeader>

                {demo ? (
                    <p className="max-w-prose rounded-md border bg-card p-4">
                        Uploading is off in the demo, so nobody's real bank
                        export ends up here. The made-up household below was put
                        in the same way a file is.
                    </p>
                ) : (
                    <Form
                        {...ImportController.store.form()}
                        resetOnSuccess
                        onError={focusFirstError}
                        className="flex max-w-xl flex-col gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <FormField
                                    name="file"
                                    label="Bank export"
                                    hint="The XLS download from ABN AMRO, up to 10 MB. The file itself is not kept."
                                    error={errors.file}
                                >
                                    {(field) => (
                                        <input
                                            {...field}
                                            type="file"
                                            accept=".xls,application/vnd.ms-excel"
                                            className="block w-full rounded-md border border-input bg-card p-2 text-sm file:mr-3 file:rounded file:border-0 file:bg-secondary file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-secondary-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring aria-invalid:border-destructive"
                                        />
                                    )}
                                </FormField>

                                <div>
                                    <Button type="submit" disabled={processing}>
                                        {processing && <Spinner />}
                                        Import
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                )}

                <section
                    aria-labelledby="imports-heading"
                    className="flex flex-col gap-3"
                >
                    <h2 id="imports-heading" className="text-lg font-semibold">
                        Imported files
                    </h2>

                    {imports.length === 0 ? (
                        <p className="text-muted-foreground">
                            Nothing has been imported yet.
                        </p>
                    ) : (
                        <div
                            role="region"
                            aria-label="Imported files, scrolls sideways"
                            tabIndex={0}
                            className="relative overflow-x-auto rounded-md border focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                        >
                            <table className="w-full text-left text-sm">
                                <thead className="border-b bg-muted/50">
                                    <tr>
                                        <th scope="col" className="px-3 py-2">
                                            File
                                        </th>
                                        <th scope="col" className="px-3 py-2">
                                            Imported
                                        </th>
                                        <th scope="col" className="px-3 py-2">
                                            Period
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right"
                                        >
                                            New
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right"
                                        >
                                            Already here
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {imports.map((row) => (
                                        <tr
                                            key={row.id}
                                            className="border-b last:border-0"
                                        >
                                            <th
                                                scope="row"
                                                className="px-3 py-2 font-medium"
                                            >
                                                <span className="break-all">
                                                    {row.fileName}
                                                </span>
                                                <span className="block font-normal text-muted-foreground">
                                                    {row.account}
                                                </span>
                                            </th>
                                            <td className="px-3 py-2 whitespace-nowrap">
                                                {row.importedOn}
                                            </td>
                                            <td className="px-3 py-2">
                                                {row.period}
                                            </td>
                                            <td className="px-3 py-2 text-right tabular-nums">
                                                {row.new}
                                            </td>
                                            <td className="px-3 py-2 text-right tabular-nums">
                                                {row.duplicates}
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

Imports.layout = {
    breadcrumbs: [
        {
            title: 'Import',
            href: ImportController.index(),
        },
    ],
};
