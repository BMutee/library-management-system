import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            xmlns="http://www.w3.org/2000/svg"
        >
            <path d="M12 7v14m0-14c-1.6-1.4-4.1-2-8-2v13c3.9 0 6.4.6 8 2m0-13c1.6-1.4 4.1-2 8-2v13c-3.9 0-6.4.6-8 2" />
        </svg>
    );
}
