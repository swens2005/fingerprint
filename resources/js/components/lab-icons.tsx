import type { ReactNode, SVGProps } from 'react';

/**
 * The sidebar's icons: thin lines in the text color with one teal dot,
 * drawn for this app. All are decoration; the link text names the page.
 */
type IconProps = SVGProps<SVGSVGElement>;

function Icon({ children, ...props }: IconProps & { children: ReactNode }) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.75"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            {...props}
        >
            {children}
        </svg>
    );
}

function Dot({ cx, cy, r = 1.8 }: { cx: number; cy: number; r?: number }) {
    return <circle cx={cx} cy={cy} r={r} className="fill-teal stroke-none" />;
}

/** A magnifying glass. */
export function OverviewIcon(props: IconProps) {
    return (
        <Icon {...props}>
            <circle cx="10.5" cy="10.5" r="6" />
            <path d="M15 15l5 5" />
            <Dot cx={10.5} cy={10.5} r={1.9} />
        </Icon>
    );
}

/** A case folder. */
export function ReportIcon(props: IconProps) {
    return (
        <Icon {...props}>
            <path d="M3 7.5V19h18V9.5h-9L10 7.5z" />
            <path d="M7 14h6" />
            <Dot cx={17} cy={14} />
        </Icon>
    );
}

/** Two cards joined by a string. */
export function CompareIcon(props: IconProps) {
    return (
        <Icon {...props}>
            <rect x="3" y="11" width="7" height="9" rx="1" />
            <rect x="14" y="11" width="7" height="9" rx="1" />
            <path d="M6.5 6Q12 11 17.5 6" />
            <Dot cx={6.5} cy={5.5} />
            <Dot cx={17.5} cy={5.5} />
        </Icon>
    );
}

/** A test tube. */
export function BudgetsIcon(props: IconProps) {
    return (
        <Icon {...props}>
            <path d="M9 3h6M10 3v15a2 2 0 0 0 4 0V3" />
            <path d="M10 11h4" />
            <Dot cx={12} cy={16} r={1.7} />
        </Icon>
    );
}

/** Two arrows going round. */
export function RecurringIcon(props: IconProps) {
    return (
        <Icon {...props}>
            <path d="M4 12a8 8 0 0 1 13.5-5.8L20 8.5M20 4v4.5h-4.5" />
            <path d="M20 12a8 8 0 0 1-13.5 5.8L4 15.5M4 20v-4.5h4.5" />
            <Dot cx={12} cy={12} r={1.9} />
        </Icon>
    );
}

/** A list with one line marked. */
export function TransactionsIcon(props: IconProps) {
    return (
        <Icon {...props}>
            <path d="M9 6h11M9 12h11M9 18h11M4 12h1M4 18h1" />
            <Dot cx={4.5} cy={6} r={1.7} />
        </Icon>
    );
}

/** An evidence tag. */
export function CategoriesIcon(props: IconProps) {
    return (
        <Icon {...props}>
            <path d="M3 12l8-8h9v9l-8 8z" />
            <Dot cx={16} cy={8} r={1.9} />
        </Icon>
    );
}

/** The ridges of a fingerprint. */
export function RulesIcon(props: IconProps) {
    return (
        <Icon {...props}>
            <path d="M12 3c-4 0-6.5 3-6.5 7s1.5 7 2.5 10M12 7c-1.8 0-3 1.4-3 3.5 0 3 1 6 2 9.5M12 3c4 0 6.5 3 6.5 7 0 2-.3 4-.8 6M12 7c1.8 0 3 1.4 3 3.5 0 3-.3 6-1 9" />
            <Dot cx={12} cy={11.5} r={1.6} />
        </Icon>
    );
}

/** An arrow into a tray. */
export function ImportIcon(props: IconProps) {
    return (
        <Icon {...props}>
            <path d="M4 14v5h16v-5M12 4v10M8 10.5l4 4 4-4" />
            <Dot cx={12} cy={4.5} />
        </Icon>
    );
}
