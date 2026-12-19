import type { Auth } from '@/types/auth';
import type { Locale } from '@/lib/i18n';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            locale: Locale;
            direction: 'ltr' | 'rtl';
            library: {
                name: string;
                logoUrl: string | null;
                contactEmail: string | null;
                phone: string | null;
                address: string | null;
                welcomeMessage: string | null;
                loanPeriodDays: number;
                maxActiveLoans: number;
            };
            auth: Auth;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
