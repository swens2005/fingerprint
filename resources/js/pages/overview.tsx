import { Head } from '@inertiajs/react';
import { overview } from '@/routes';

export default function Overview() {
    return (
        <>
            <Head title="Overview" />

            <div className="flex flex-col gap-4 p-4">
                <h1 className="text-xl font-semibold">Overview</h1>
                <p className="text-muted-foreground">
                    Nothing has been imported yet.
                </p>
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
