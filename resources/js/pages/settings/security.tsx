import { Head } from '@inertiajs/react';
import type { Props as ManageTwoFactorProps } from '@/components/manage-two-factor';
import ManageTwoFactor from '@/components/manage-two-factor';
import { edit } from '@/routes/security';

// There is no password form: the password comes from the environment
// (docs/decisions/0004-owner-account-from-settings.md).
export default function Security(props: ManageTwoFactorProps) {
    return (
        <>
            <Head title="Security settings" />

            {/* The page's heading is in the settings layout. */}
            <ManageTwoFactor
                canManageTwoFactor={props.canManageTwoFactor}
                requiresConfirmation={props.requiresConfirmation}
                twoFactorEnabled={props.twoFactorEnabled}
            />
        </>
    );
}

Security.layout = {
    breadcrumbs: [
        {
            title: 'Security settings',
            href: edit(),
        },
    ],
};
