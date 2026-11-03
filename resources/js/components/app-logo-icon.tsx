import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="1 1 30 30" xmlns="http://www.w3.org/2000/svg">
            <path
                d="M6 6v20M6 16h20v10"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
            <g fill="currentColor">
                <circle cx="6" cy="6" r="3.5" />
                <circle cx="6" cy="16" r="3.5" />
                <circle cx="6" cy="26" r="3.5" />
                <circle cx="16" cy="16" r="3.5" />
                <circle cx="26" cy="16" r="3.5" />
                <circle cx="26" cy="26" r="3.5" />
                <g opacity="0.35">
                    <circle cx="16" cy="6" r="2.5" />
                    <circle cx="26" cy="6" r="2.5" />
                    <circle cx="16" cy="26" r="2.5" />
                </g>
            </g>
        </svg>
    );
}
