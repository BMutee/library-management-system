import { Link } from '@inertiajs/react';
import { t } from '@/lib/i18n';

type PageLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export function Pagination({ links }: { links: PageLink[] }) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <nav
            aria-label={t('Pagination')}
            className="flex flex-wrap gap-1 border-t p-3"
        >
            {links.map((link, index) => {
                const label = link.label
                    .replace('&laquo;', '')
                    .replace('&raquo;', '')
                    .trim();
                const className = `rounded-md border px-3 py-1.5 text-sm ${
                    link.active
                        ? 'bg-primary text-primary-foreground'
                        : 'bg-background'
                } ${link.url ? '' : 'pointer-events-none opacity-50'}`;

                return link.url ? (
                    <Link
                        key={`${link.label}-${index}`}
                        href={link.url}
                        aria-current={link.active ? 'page' : undefined}
                        className={className}
                    >
                        {label}
                    </Link>
                ) : (
                    <span
                        key={`${link.label}-${index}`}
                        aria-disabled="true"
                        className={className}
                    >
                        {label}
                    </span>
                );
            })}
        </nav>
    );
}
