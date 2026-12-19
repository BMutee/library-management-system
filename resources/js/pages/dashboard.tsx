import { Head } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowUpRight,
    BookMarked,
    BookOpen,
    Bookmark,
    UsersRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { formatDate, formatNumber, t } from '@/lib/i18n';
import { dashboard } from '@/routes';

type DashboardProps = {
    libraryName: string;
    stats: {
        titles: number;
        members: number;
        activeLoans: number;
        overdueLoans: number;
        reservations: number;
    };
    overdue: Array<{
        id: number;
        due_at: string;
        book: { id: number; title: string };
        member: { id: number; name: string; member_number: string };
    }>;
    canManage: boolean;
};

function StatCard({
    label,
    value,
    href,
    icon: Icon,
    highlight = false,
}: {
    label: string;
    value: number;
    href: string;
    icon: LucideIcon;
    highlight?: boolean;
}) {
    return (
        <a
            href={href}
            className="group rounded-2xl border border-border/70 bg-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-primary/35 hover:shadow-lg hover:shadow-primary/5"
        >
            <div className="flex items-start justify-between">
                <span
                    className={`flex size-10 items-center justify-center rounded-xl ${
                        highlight
                            ? 'bg-amber-500/10 text-amber-700 dark:text-amber-300'
                            : 'bg-primary/10 text-primary'
                    }`}
                >
                    <Icon className="size-5" />
                </span>
                <ArrowUpRight className="size-4 text-muted-foreground transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-primary" />
            </div>
            <p className="mt-5 text-sm font-medium text-muted-foreground">
                {t(label)}
            </p>
            <p className="mt-1 text-3xl font-semibold tracking-tight">
                {formatNumber(value)}
            </p>
        </a>
    );
}

export default function Dashboard({
    libraryName,
    stats,
    overdue,
    canManage,
}: DashboardProps) {
    return (
        <>
            <Head title={t('Dashboard')} />
            <main className="mx-auto w-full max-w-[1400px] space-y-7 p-4 md:space-y-8 md:p-8">
                <header className="relative isolate overflow-hidden rounded-[1.75rem] bg-primary px-6 py-7 text-primary-foreground shadow-lg shadow-primary/10 sm:px-8 sm:py-9">
                    <div
                        aria-hidden="true"
                        className="absolute -top-20 right-0 -z-10 size-72 rounded-full border-[40px] border-white/5"
                    />
                    <div
                        aria-hidden="true"
                        className="absolute -right-10 -bottom-36 -z-10 size-80 rounded-full bg-white/5"
                    />
                    <div className="flex flex-wrap items-end justify-between gap-5">
                        <div>
                            <p className="text-xs font-semibold tracking-[0.18em] text-primary-foreground/70 uppercase">
                                {t('Your library at a glance')}
                            </p>
                            <h1 className="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">
                                {t('Welcome to {name}', { name: libraryName })}
                            </h1>
                            <p className="mt-2 max-w-xl text-sm leading-6 text-primary-foreground/80">
                                {t(
                                    'Keep your collection moving and your community connected.',
                                )}
                            </p>
                        </div>
                        {canManage && (
                            <a
                                href="/members"
                                className="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2.5 text-sm font-semibold text-primary shadow-sm transition hover:-translate-y-0.5 hover:bg-white/90"
                            >
                                {t('Register a member')}
                                <ArrowUpRight className="size-4" />
                            </a>
                        )}
                    </div>
                </header>

                <section
                    aria-label={t('Library statistics')}
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5"
                >
                    <StatCard
                        label="Titles"
                        value={stats.titles}
                        href="/books"
                        icon={BookMarked}
                    />
                    <StatCard
                        label="Members"
                        value={stats.members}
                        href="/members"
                        icon={UsersRound}
                    />
                    <StatCard
                        label="Active loans"
                        value={stats.activeLoans}
                        href="/loans"
                        icon={BookOpen}
                    />
                    <StatCard
                        label="Overdue loans"
                        value={stats.overdueLoans}
                        href="/loans"
                        icon={AlertTriangle}
                        highlight={stats.overdueLoans > 0}
                    />
                    <StatCard
                        label="Reservations"
                        value={stats.reservations}
                        href="/reservations"
                        icon={Bookmark}
                    />
                </section>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-card shadow-sm">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border/70 px-5 py-4 sm:px-6">
                        <div>
                            <div className="flex items-center gap-2">
                                <span className="flex size-8 items-center justify-center rounded-lg bg-amber-500/10 text-amber-700 dark:text-amber-300">
                                    <AlertTriangle className="size-4" />
                                </span>
                                <h2 className="font-semibold tracking-tight">
                                    {t('Needs a little attention')}
                                </h2>
                            </div>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {t('Overdue loans to follow up on.')}
                            </p>
                        </div>
                        <a
                            href="/loans"
                            className="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline"
                        >
                            {t('View all loans')}
                            <ArrowUpRight className="size-4" />
                        </a>
                    </div>
                    {overdue.length === 0 ? (
                        <div className="flex flex-col items-center px-5 py-12 text-center">
                            <span className="flex size-12 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                                <BookOpen className="size-5" />
                            </span>
                            <p className="mt-4 font-medium">
                                {t('All caught up')}
                            </p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {t(
                                    'There are no overdue loans to follow up on.',
                                )}
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted/55 text-xs tracking-wide text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-5 py-3 font-semibold sm:px-6">
                                            {t('Book')}
                                        </th>
                                        <th className="px-5 py-3 font-semibold sm:px-6">
                                            {t('Member')}
                                        </th>
                                        <th className="px-5 py-3 font-semibold sm:px-6">
                                            {t('Due date')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {overdue.map((loan) => (
                                        <tr
                                            key={loan.id}
                                            className="border-t border-border/60 transition hover:bg-muted/35"
                                        >
                                            <td className="px-5 py-4 font-medium sm:px-6">
                                                {loan.book.title}
                                            </td>
                                            <td className="px-5 py-4 sm:px-6">
                                                <span>{loan.member.name}</span>
                                                <span className="ml-2 text-xs text-muted-foreground">
                                                    {loan.member.member_number}
                                                </span>
                                            </td>
                                            <td className="px-5 py-4 text-amber-700 sm:px-6 dark:text-amber-300">
                                                {formatDate(loan.due_at)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </main>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
