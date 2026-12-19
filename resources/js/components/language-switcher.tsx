import { router, usePage } from '@inertiajs/react';
import { Languages } from 'lucide-react';
import { t } from '@/lib/i18n';

export default function LanguageSwitcher({
    className = '',
}: {
    className?: string;
}) {
    const { locale } = usePage().props;

    return (
        <label
            className={`inline-flex items-center gap-2 rounded-full border border-border bg-card px-3 py-2 text-sm shadow-sm ${className}`}
        >
            <Languages className="size-4 text-primary" aria-hidden="true" />
            <span className="sr-only">{t('Language')}</span>
            <select
                aria-label={t('Language')}
                className="max-w-32 cursor-pointer bg-transparent text-sm font-medium outline-none"
                value={locale}
                onChange={(event) => {
                    const nextLocale = event.currentTarget.value;
                    if (
                        nextLocale !== 'en' &&
                        nextLocale !== 'fa' &&
                        nextLocale !== 'ps'
                    ) {
                        return;
                    }

                    document.documentElement.lang = nextLocale;
                    document.documentElement.dir =
                        nextLocale === 'en' ? 'ltr' : 'rtl';
                    router.post(
                        '/locale',
                        { locale: nextLocale },
                        {
                            preserveScroll: true,
                            onSuccess: () => window.location.reload(),
                        },
                    );
                }}
            >
                <option value="en">English</option>
                <option value="fa">فارسی</option>
                <option value="ps">پښتو</option>
            </select>
        </label>
    );
}
