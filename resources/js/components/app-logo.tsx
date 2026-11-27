import { usePage } from '@inertiajs/react';

import badge from '../../images/badge.webp';

export default function AppLogo() {
    const { name } = usePage().props;

    return (
        <>
            <img
                src={badge}
                alt=""
                width={96}
                height={96}
                className="size-10 shrink-0 group-data-[collapsible=icon]:size-8"
            />
            <div className="ml-1 grid flex-1 text-left">
                <span className="truncate font-display text-lg leading-none font-extrabold">
                    {name}
                </span>
                <span className="lab-label truncate text-[0.62rem]">
                    Money lab
                </span>
            </div>
        </>
    );
}
