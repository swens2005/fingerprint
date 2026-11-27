import type { SVGAttributes } from 'react';

// A placeholder mark (three ridges) until the look is approved (Phase 5).
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 40 40"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <path
                d="M8 34V20a12 12 0 0 1 24 0v14M14 34V20a6 6 0 0 1 12 0v14M20 34V20"
                fill="none"
                stroke="currentColor"
                strokeWidth="3"
                strokeLinecap="round"
            />
        </svg>
    );
}
