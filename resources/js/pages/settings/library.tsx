import { Form, Head } from '@inertiajs/react';
import { ImagePlus, Landmark } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';

type Settings = {
    library_name: string;
    logo_path: string | null;
    logo_url: string | null;
    contact_email: string | null;
    phone: string | null;
    address: string | null;
    welcome_message_en: string | null;
    welcome_message_fa: string | null;
    welcome_message_ps: string | null;
    loan_period_days: number;
    max_active_loans: number;
};

export default function LibrarySettings({ settings }: { settings: Settings }) {
    return (
        <>
            <Head title={t('Library settings')} />
            <div className="space-y-6">
                <header className="flex items-start gap-3">
                    <span className="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                        <Landmark className="size-5" />
                    </span>
                    <div>
                        <h1 className="text-xl font-semibold tracking-tight">
                            {t('Library profile')}
                        </h1>
                        <p className="mt-1 text-sm leading-6 text-muted-foreground">
                            {t(
                                'Manage your library details and lending rules.',
                            )}
                        </p>
                    </div>
                </header>

                <Form
                    action="/settings/library"
                    method="put"
                    className="space-y-8"
                >
                    {({ errors, processing }) => (
                        <>
                            <section className="space-y-5 rounded-2xl border border-border/70 bg-card p-5 shadow-sm">
                                <div className="grid gap-2">
                                    <Label htmlFor="library_name">
                                        {t('Library name')}
                                    </Label>
                                    <Input
                                        id="library_name"
                                        name="library_name"
                                        defaultValue={settings.library_name}
                                        maxLength={120}
                                        required
                                    />
                                    <InputError message={errors.library_name} />
                                </div>

                                <div className="grid gap-2">
                                    {(
                                        [
                                            ['en', 'English'],
                                            ['fa', 'Persian'],
                                            ['ps', 'Pashto'],
                                        ] as const
                                    ).map(([locale, language]) => {
                                        const field =
                                            `welcome_message_${locale}` as const;

                                        return (
                                            <div
                                                key={locale}
                                                className="grid gap-2"
                                            >
                                                <Label htmlFor={field}>
                                                    {t(
                                                        `${language} welcome message`,
                                                    )}
                                                </Label>
                                                <textarea
                                                    id={field}
                                                    name={field}
                                                    defaultValue={
                                                        settings[field] ?? ''
                                                    }
                                                    maxLength={500}
                                                    rows={3}
                                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm transition outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring"
                                                />
                                                <InputError
                                                    message={errors[field]}
                                                />
                                            </div>
                                        );
                                    })}
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="contact_email">
                                            {t('Contact email')}
                                        </Label>
                                        <Input
                                            id="contact_email"
                                            name="contact_email"
                                            type="email"
                                            defaultValue={
                                                settings.contact_email ?? ''
                                            }
                                            autoComplete="email"
                                        />
                                        <InputError
                                            message={errors.contact_email}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="phone">
                                            {t('Phone')}
                                        </Label>
                                        <Input
                                            id="phone"
                                            name="phone"
                                            type="tel"
                                            defaultValue={settings.phone ?? ''}
                                            autoComplete="tel"
                                            maxLength={40}
                                        />
                                        <InputError message={errors.phone} />
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="address">
                                        {t('Address')}
                                    </Label>
                                    <Input
                                        id="address"
                                        name="address"
                                        defaultValue={settings.address ?? ''}
                                        autoComplete="street-address"
                                        maxLength={255}
                                    />
                                    <InputError message={errors.address} />
                                </div>

                                <div className="grid gap-3">
                                    <Label htmlFor="logo">
                                        {t('Library logo')}
                                    </Label>
                                    {settings.logo_url && (
                                        <div className="flex items-center gap-3">
                                            <img
                                                src={settings.logo_url}
                                                alt={settings.library_name}
                                                className="size-16 rounded-xl border border-border object-cover"
                                            />
                                            <label className="flex items-center gap-2 text-sm text-muted-foreground">
                                                <input
                                                    type="checkbox"
                                                    name="remove_logo"
                                                    value="1"
                                                    className="size-4 accent-primary"
                                                />
                                                {t('Remove current logo')}
                                            </label>
                                        </div>
                                    )}
                                    <label
                                        htmlFor="logo"
                                        className="flex min-h-24 cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-border bg-muted/30 px-4 py-5 text-center transition hover:border-primary/50 hover:bg-primary/5"
                                    >
                                        <ImagePlus className="size-5 text-primary" />
                                        <span className="text-sm font-medium">
                                            {t('Upload a logo')}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {t(
                                                'Recommended: square image, up to 2 MB.',
                                            )}
                                        </span>
                                        <input
                                            id="logo"
                                            name="logo"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            className="sr-only"
                                        />
                                    </label>
                                    <InputError message={errors.logo} />
                                </div>
                            </section>

                            <section className="space-y-5 rounded-2xl border border-border/70 bg-card p-5 shadow-sm">
                                <div>
                                    <h2 className="font-semibold tracking-tight">
                                        {t('Lending rules')}
                                    </h2>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {t(
                                            'These rules apply to new loans and reservation fulfillment.',
                                        )}
                                    </p>
                                </div>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="loan_period_days">
                                            {t('Loan period (days)')}
                                        </Label>
                                        <Input
                                            id="loan_period_days"
                                            name="loan_period_days"
                                            type="number"
                                            min="1"
                                            max="60"
                                            defaultValue={
                                                settings.loan_period_days
                                            }
                                            required
                                        />
                                        <p className="text-xs text-muted-foreground">
                                            {t('Use 1 to 60 days.')}
                                        </p>
                                        <InputError
                                            message={errors.loan_period_days}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="max_active_loans">
                                            {t(
                                                'Maximum active loans per member',
                                            )}
                                        </Label>
                                        <Input
                                            id="max_active_loans"
                                            name="max_active_loans"
                                            type="number"
                                            min="1"
                                            max="50"
                                            defaultValue={
                                                settings.max_active_loans
                                            }
                                            required
                                        />
                                        <p className="text-xs text-muted-foreground">
                                            {t('Use 1 to 50 books per member.')}
                                        </p>
                                        <InputError
                                            message={errors.max_active_loans}
                                        />
                                    </div>
                                </div>
                            </section>

                            <Button disabled={processing}>
                                {t('Save settings')}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

LibrarySettings.layout = {
    breadcrumbs: [
        {
            title: 'Library settings',
            href: '/settings/library',
        },
    ],
};
