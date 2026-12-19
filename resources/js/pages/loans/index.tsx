import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { formatDate, formatNumber, t } from '@/lib/i18n';

type Loan = {
    id: number;
    borrowed_at: string;
    due_at: string;
    returned_at: string | null;
    book: { id: number; title: string };
    member: { id: number; name: string; member_number: string };
};

type Props = {
    loans: {
        data: Loan[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    books: Array<{ id: number; title: string; available_copies: number }>;
    members: Array<{ id: number; name: string; member_number: string }>;
    loanPeriodDays: number;
};

export default function Loans({
    loans,
    books,
    members,
    loanPeriodDays,
}: Props) {
    const dueDefault = new Date(
        Date.now() + loanPeriodDays * 24 * 60 * 60 * 1000,
    )
        .toISOString()
        .slice(0, 10);

    return (
        <>
            <Head title={t('Loans')} />
            <main className="mx-auto w-full max-w-[1400px] space-y-7 p-4 md:space-y-8 md:p-8">
                <header>
                    <p className="text-xs font-semibold tracking-[0.18em] text-primary uppercase">
                        {t('Circulation')}
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                        {t('Loans')}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {t('Issue books, track due dates, and record returns.')}
                    </p>
                </header>

                <section className="rounded-2xl border border-border/70 bg-card p-5 shadow-sm md:p-6">
                    <h2 className="mb-5 font-semibold tracking-tight">
                        {t('Issue a book')}
                    </h2>
                    <Form
                        action="/loans"
                        method="post"
                        className="grid gap-4 md:grid-cols-3"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="book_id">{t('Book')}</Label>
                                    <select
                                        id="book_id"
                                        name="book_id"
                                        required
                                        className="h-10 rounded-md border border-input bg-background px-3 text-sm shadow-sm transition outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        <option value="">
                                            {t('Select an available title')}
                                        </option>
                                        {books.map((book) => (
                                            <option
                                                key={book.id}
                                                value={book.id}
                                            >
                                                {book.title} (
                                                {formatNumber(
                                                    book.available_copies,
                                                )}{' '}
                                                {t('available')})
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.book_id} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="member_id">
                                        {t('Member')}
                                    </Label>
                                    <select
                                        id="member_id"
                                        name="member_id"
                                        required
                                        className="h-10 rounded-md border border-input bg-background px-3 text-sm shadow-sm transition outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    >
                                        <option value="">
                                            {t('Select a member')}
                                        </option>
                                        {members.map((member) => (
                                            <option
                                                key={member.id}
                                                value={member.id}
                                            >
                                                {member.name} (
                                                {member.member_number})
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.member_id} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="due_at">
                                        {t('Due date')}
                                    </Label>
                                    <input
                                        id="due_at"
                                        name="due_at"
                                        type="date"
                                        min={new Date()
                                            .toISOString()
                                            .slice(0, 10)}
                                        defaultValue={dueDefault}
                                        required
                                        className="h-10 rounded-md border border-input bg-background px-3 text-sm shadow-sm transition outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    />
                                    <InputError message={errors.due_at} />
                                </div>
                                <div className="md:col-span-3">
                                    <Button
                                        disabled={
                                            processing ||
                                            books.length === 0 ||
                                            members.length === 0
                                        }
                                    >
                                        {t('Issue loan')}
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </section>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-card shadow-sm">
                    <h2 className="border-b border-border/70 p-4 font-semibold sm:px-5">
                        {t('Loan history')}
                    </h2>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/55 text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Book')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Member')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Borrowed')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Due')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Status')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Action')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {loans.data.map((loan) => {
                                    const overdue =
                                        !loan.returned_at &&
                                        new Date(loan.due_at) < new Date();
                                    return (
                                        <tr
                                            key={loan.id}
                                            className="border-t border-border/60 transition hover:bg-muted/35"
                                        >
                                            <td className="px-4 py-3">
                                                {loan.book.title}
                                            </td>
                                            <td className="px-4 py-3">
                                                {loan.member.name} (
                                                {loan.member.member_number})
                                            </td>
                                            <td className="px-4 py-3">
                                                {formatDate(loan.borrowed_at)}
                                            </td>
                                            <td className="px-4 py-3">
                                                {formatDate(loan.due_at)}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${
                                                        loan.returned_at
                                                            ? 'bg-muted text-muted-foreground'
                                                            : overdue
                                                              ? 'bg-amber-500/10 text-amber-800 dark:text-amber-300'
                                                              : 'bg-primary/10 text-primary'
                                                    }`}
                                                >
                                                    {loan.returned_at
                                                        ? t('Returned')
                                                        : overdue
                                                          ? t('Overdue')
                                                          : t('On loan')}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3">
                                                {!loan.returned_at && (
                                                    <Form
                                                        action={`/loans/${loan.id}/return`}
                                                        method="post"
                                                    >
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                        >
                                                            {t('Record return')}
                                                        </Button>
                                                    </Form>
                                                )}
                                            </td>
                                        </tr>
                                    );
                                })}
                                {loans.data.length === 0 && (
                                    <tr>
                                        <td
                                            className="px-4 py-8 text-center text-muted-foreground"
                                            colSpan={6}
                                        >
                                            {t('No loans recorded.')}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={loans.links} />
                </section>
            </main>
        </>
    );
}
