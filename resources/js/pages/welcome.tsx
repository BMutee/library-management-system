import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ArrowUpRight,
    BookMarked,
    BookOpen,
    Bookmark,
    Database,
    Sparkles,
    UsersRound,
} from 'lucide-react';
import { dashboard, login } from '@/routes';
import LanguageSwitcher from '@/components/language-switcher';
import { t } from '@/lib/i18n';

const features = [
    {
        icon: BookMarked,
        title: 'A thoughtful catalog',
        description:
            'Find titles quickly, keep inventory current, and see what is available at a glance.',
    },
    {
        icon: UsersRound,
        title: 'Member records',
        description:
            'Keep a simple directory of your community and manage member status in one place.',
    },
    {
        icon: Bookmark,
        title: 'Circulation made clear',
        description:
            'Issue and return books, spot overdue items, and work through reservations in order.',
    },
];

export default function Welcome() {
    const { auth, name, library } = usePage().props;
    const workspaceHref = auth.user ? dashboard() : login();
    const workspaceLabel = auth.user ? t('Open dashboard') : t('Staff sign in');

    return (
        <>
            <Head title={t('Welcome')} />
            <main className="relative isolate min-h-screen overflow-hidden bg-background text-foreground">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -top-48 left-1/3 -z-10 size-[34rem] rounded-full bg-primary/10 blur-3xl"
                />
                <header className="mx-auto flex w-full max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-10">
                    <Link href="/" className="group flex items-center gap-3">
                        <span className="flex size-11 items-center justify-center overflow-hidden rounded-2xl bg-primary text-primary-foreground shadow-sm transition-transform group-hover:-rotate-3">
                            {library.logoUrl ? (
                                <img
                                    src={library.logoUrl}
                                    alt=""
                                    className="size-full object-cover"
                                />
                            ) : (
                                <BookOpen className="size-5" />
                            )}
                        </span>
                        <span className="grid">
                            <span className="font-semibold tracking-tight">
                                {name}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                {t('Library, thoughtfully managed')}
                            </span>
                        </span>
                    </Link>

                    <nav className="flex items-center gap-3">
                        <LanguageSwitcher className="hidden sm:inline-flex" />
                        <a
                            href="#features"
                            className="hidden px-3 py-2 text-sm font-medium text-muted-foreground transition hover:text-foreground sm:inline-flex"
                        >
                            {t('Features')}
                        </a>
                        <Link
                            href={workspaceHref}
                            className="inline-flex items-center gap-2 rounded-full border border-border bg-card px-4 py-2.5 text-sm font-semibold shadow-sm transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md"
                        >
                            {workspaceLabel}
                            <ArrowUpRight className="size-4" />
                        </Link>
                    </nav>
                </header>

                <section className="mx-auto grid w-full max-w-7xl items-center gap-14 px-5 pt-10 pb-20 sm:px-8 md:pt-16 lg:grid-cols-[1.03fr_0.97fr] lg:gap-16 lg:px-10 lg:pt-20 lg:pb-28">
                    <div className="max-w-2xl">
                        <div className="mb-6 inline-flex items-center gap-2 rounded-full border border-primary/15 bg-primary/5 px-3.5 py-2 text-xs font-semibold tracking-wide text-primary">
                            <Sparkles className="size-3.5" />
                            {t('LIBRARY MANAGEMENT SYSTEM')}
                        </div>
                        <h1 className="text-5xl leading-[1.06] font-semibold tracking-[-0.045em] sm:text-6xl lg:text-7xl">
                            {t('Make room for good stories.')}
                        </h1>
                        <p className="mt-6 max-w-xl text-lg leading-8 text-muted-foreground">
                            {library.welcomeMessage
                                ? library.welcomeMessage
                                : t(
                                      'Manage your catalog, members, loans, and reservations in one place.',
                                  )}
                        </p>

                        <div className="mt-8 flex flex-wrap items-center gap-3">
                            <Link
                                href={workspaceHref}
                                className="group inline-flex items-center gap-2 rounded-full bg-primary px-6 py-3.5 text-sm font-semibold text-primary-foreground shadow-lg shadow-primary/15 transition hover:-translate-y-0.5 hover:shadow-xl"
                            >
                                {workspaceLabel}
                                <ArrowRight className="size-4 transition-transform group-hover:translate-x-1" />
                            </Link>
                            <a
                                href="https://github.com/BMutee/library-management-system"
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center gap-2 rounded-full px-5 py-3.5 text-sm font-semibold text-foreground transition hover:bg-muted"
                            >
                                {t('Explore the project')}
                                <ArrowUpRight className="size-4" />
                            </a>
                        </div>

                        {!auth.user && (
                            <div className="mt-8 flex max-w-xl gap-3 rounded-2xl border border-border/80 bg-card/80 p-4 shadow-sm">
                                <span className="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl bg-secondary text-primary">
                                    <Database className="size-4" />
                                </span>
                                <p className="text-sm leading-6 text-muted-foreground">
                                    {t(
                                        'Your library runs locally on SQLite. Create the first staff account in the server terminal with',
                                    )}{' '}
                                    <code className="rounded-md bg-muted px-1.5 py-1 font-mono text-xs text-foreground">
                                        php artisan library:bootstrap-admin
                                    </code>
                                    .
                                </p>
                            </div>
                        )}
                        <p className="mt-6 text-xs text-muted-foreground">
                            {t(
                                'Review your existing catalog and member records before relying on them.',
                            )}
                        </p>
                    </div>

                    <div
                        aria-label={t(
                            'Library management workspace illustration',
                        )}
                        className="relative mx-auto w-full max-w-[34rem]"
                    >
                        <div
                            aria-hidden="true"
                            className="absolute inset-8 rounded-[3rem] bg-primary/15 blur-3xl"
                        />
                        <div className="relative overflow-hidden rounded-[2rem] border border-border/70 bg-card p-4 shadow-2xl shadow-emerald-950/10 sm:p-6">
                            <div className="flex items-center justify-between gap-3 px-1 pb-5">
                                <div className="flex items-center gap-3">
                                    <span className="flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                        <BookMarked className="size-5" />
                                    </span>
                                    <div>
                                        <p className="text-sm font-semibold">
                                            {t(
                                                'A little library, well organized',
                                            )}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {t('Your local workspace')}
                                        </p>
                                    </div>
                                </div>
                                <span className="rounded-full bg-secondary px-3 py-1.5 text-xs font-medium text-secondary-foreground">
                                    {t('SQLite database')}
                                </span>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-[1.1fr_0.9fr]">
                                <div className="relative flex min-h-60 flex-col justify-between overflow-hidden rounded-2xl bg-primary p-6 text-primary-foreground">
                                    <BookOpen
                                        aria-hidden="true"
                                        className="absolute -right-6 -bottom-7 size-44 opacity-[0.12]"
                                    />
                                    <span className="relative flex size-11 items-center justify-center rounded-xl border border-white/20 bg-white/10">
                                        <BookOpen className="size-5" />
                                    </span>
                                    <div className="relative">
                                        <p className="text-xs font-medium tracking-[0.18em] text-primary-foreground/70 uppercase">
                                            {name}
                                        </p>
                                        <p className="mt-2 text-2xl leading-tight font-semibold tracking-tight">
                                            {t('Stories find their people.')}
                                        </p>
                                    </div>
                                </div>
                                <div className="grid gap-3">
                                    <div className="flex flex-col justify-between rounded-2xl bg-secondary/75 p-4">
                                        <span className="flex size-9 items-center justify-center rounded-xl bg-card text-primary shadow-sm">
                                            <BookMarked className="size-4" />
                                        </span>
                                        <div className="mt-6">
                                            <p className="text-sm font-semibold">
                                                {t('Catalog')}
                                            </p>
                                            <p className="mt-1 text-xs leading-5 text-muted-foreground">
                                                {t(
                                                    'Titles and inventory in one place.',
                                                )}
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex flex-col justify-between rounded-2xl bg-muted p-4">
                                        <span className="flex size-9 items-center justify-center rounded-xl bg-card text-primary shadow-sm">
                                            <Bookmark className="size-4" />
                                        </span>
                                        <div className="mt-6">
                                            <p className="text-sm font-semibold">
                                                {t('Circulation')}
                                            </p>
                                            <p className="mt-1 text-xs leading-5 text-muted-foreground">
                                                {t(
                                                    'Loans, returns, and fair queues.',
                                                )}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div
                                aria-hidden="true"
                                className="mt-4 flex h-20 items-end gap-2 overflow-hidden rounded-2xl bg-muted/70 px-4 pt-4"
                            >
                                <span className="h-12 w-[14%] rounded-t-lg bg-amber-700/80" />
                                <span className="h-16 w-[12%] rounded-t-lg bg-primary/80" />
                                <span className="h-14 w-[18%] rounded-t-lg bg-sky-800/75" />
                                <span className="h-11 w-[13%] rounded-t-lg bg-rose-800/70" />
                                <span className="h-16 w-[15%] rounded-t-lg bg-lime-800/75" />
                                <span className="h-12 w-[11%] rounded-t-lg bg-orange-700/75" />
                                <span className="h-14 w-[17%] rounded-t-lg bg-violet-800/70" />
                                <div className="ml-auto self-center rounded-full bg-card px-3 py-1.5 text-[11px] font-medium text-muted-foreground shadow-sm">
                                    {t('Ready to personalize')}
                                </div>
                            </div>
                        </div>
                        <div className="absolute -right-2 -bottom-5 hidden items-center gap-3 rounded-2xl border border-border/70 bg-card px-4 py-3 shadow-xl sm:flex">
                            <span className="flex size-9 items-center justify-center rounded-full bg-primary/10 text-primary">
                                <UsersRound className="size-4" />
                            </span>
                            <div>
                                <p className="text-xs font-semibold">
                                    {t('Your community')}
                                </p>
                                <p className="text-[11px] text-muted-foreground">
                                    {t('Members, made simple')}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <section
                    id="features"
                    className="border-y border-border/70 bg-card/65"
                >
                    <div className="mx-auto w-full max-w-7xl px-5 py-20 sm:px-8 lg:px-10">
                        <div className="mb-10 max-w-2xl">
                            <p className="text-xs font-semibold tracking-[0.18em] text-primary uppercase">
                                {t('THE EVERYDAY ESSENTIALS')}
                            </p>
                            <h2 className="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">
                                {t('Less time searching. More time sharing.')}
                            </h2>
                            <p className="mt-4 leading-7 text-muted-foreground">
                                {t(
                                    'A focused set of tools for the rhythms of a community library—without an external database service.',
                                )}
                            </p>
                        </div>
                        <div className="grid gap-4 md:grid-cols-3">
                            {features.map(
                                ({ icon: Icon, title, description }) => (
                                    <article
                                        key={title}
                                        className="rounded-2xl border border-border/70 bg-background p-6 transition hover:-translate-y-1 hover:border-primary/30 hover:shadow-lg hover:shadow-primary/5"
                                    >
                                        <span className="flex size-11 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                                            <Icon className="size-5" />
                                        </span>
                                        <h3 className="mt-5 font-semibold tracking-tight">
                                            {t(title)}
                                        </h3>
                                        <p className="mt-2 text-sm leading-6 text-muted-foreground">
                                            {t(description)}
                                        </p>
                                    </article>
                                ),
                            )}
                        </div>
                    </div>
                </section>

                <footer className="mx-auto flex w-full max-w-7xl flex-col gap-3 px-5 py-7 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-10">
                    <span>
                        {name} · {t('Manage your library in one place.')}
                    </span>
                    <span>
                        {[library.address, library.phone, library.contactEmail]
                            .filter(Boolean)
                            .join(' · ') ||
                            t('Update your library details from Settings.')}
                    </span>
                    <LanguageSwitcher className="self-start sm:hidden" />
                </footer>
            </main>
        </>
    );
}
