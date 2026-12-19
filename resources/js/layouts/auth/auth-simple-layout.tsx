import { Link } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import LanguageSwitcher from '@/components/language-switcher';
import { t } from '@/lib/i18n';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name, library } = usePage().props;

    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
            <LanguageSwitcher className="absolute top-4 right-4" />
            <div className="w-full max-w-sm">
                <div className="flex flex-col gap-8">
                    <div className="flex flex-col items-center gap-4">
                        <Link
                            href={home()}
                            className="flex flex-col items-center gap-2 font-medium"
                        >
                            <div className="mb-1 flex items-center gap-2">
                                <span className="flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                    {library.logoUrl ? (
                                        <img
                                            src={library.logoUrl}
                                            alt=""
                                            className="size-full rounded-xl object-cover"
                                        />
                                    ) : (
                                        <AppLogoIcon className="size-6 fill-current" />
                                    )}
                                </span>
                                <span className="font-semibold">{name}</span>
                            </div>
                            <span className="sr-only">{t(title ?? '')}</span>
                        </Link>

                        <div className="space-y-2 text-center">
                            <h1 className="text-xl font-medium">
                                {t(title ?? '')}
                            </h1>
                            <p className="text-center text-sm text-muted-foreground">
                                {t(description ?? '')}
                            </p>
                        </div>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
