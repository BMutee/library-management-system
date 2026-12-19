import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { formatDate, formatNumber, t } from '@/lib/i18n';

type Reservation = {
    id: number;
    status: 'queued' | 'fulfilled' | 'cancelled';
    reserved_at: string;
    book: { id: number; title: string; available_copies: number };
    member: { id: number; name: string; member_number: string };
};

type Props = {
    reservations: {
        data: Reservation[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    books: Array<{ id: number; title: string; available_copies: number }>;
    members: Array<{ id: number; name: string; member_number: string }>;
};

export default function Reservations({ reservations, books, members }: Props) {
    return (
        <>
            <Head title={t('Reservations')} />
            <main className="mx-auto w-full max-w-[1400px] space-y-7 p-4 md:space-y-8 md:p-8">
                <header>
                    <p className="text-xs font-semibold tracking-[0.18em] text-primary uppercase">
                        {t('Circulation')}
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                        {t('Reservations')}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {t(
                            'Queue titles for members and fulfill them in order.',
                        )}
                    </p>
                </header>

                <section className="rounded-2xl border border-border/70 bg-card p-5 shadow-sm md:p-6">
                    <h2 className="mb-5 font-semibold tracking-tight">
                        {t('Add to the queue')}
                    </h2>
                    <Form
                        action="/reservations"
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
                                            {t('Select a title')}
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
                                <div className="flex items-end">
                                    <Button
                                        disabled={
                                            processing ||
                                            books.length === 0 ||
                                            members.length === 0
                                        }
                                    >
                                        {t('Reserve title')}
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </section>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-card shadow-sm">
                    <h2 className="border-b border-border/70 p-4 font-semibold sm:px-5">
                        {t('Reservation queue')}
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
                                        {t('Reserved')}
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
                                {reservations.data.map((reservation) => (
                                    <tr
                                        key={reservation.id}
                                        className="border-t border-border/60 transition hover:bg-muted/35"
                                    >
                                        <td className="px-4 py-3">
                                            {reservation.book.title}
                                        </td>
                                        <td className="px-4 py-3">
                                            {reservation.member.name} (
                                            {reservation.member.member_number})
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatDate(
                                                reservation.reserved_at,
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize ${
                                                    reservation.status ===
                                                    'queued'
                                                        ? 'bg-primary/10 text-primary'
                                                        : reservation.status ===
                                                            'fulfilled'
                                                          ? 'bg-sky-500/10 text-sky-800 dark:text-sky-300'
                                                          : 'bg-muted text-muted-foreground'
                                                }`}
                                            >
                                                {t(reservation.status)}
                                            </span>
                                        </td>
                                        <td className="flex gap-2 px-4 py-3">
                                            {reservation.status === 'queued' &&
                                                reservation.book
                                                    .available_copies > 0 && (
                                                    <Form
                                                        action={`/reservations/${reservation.id}/fulfill`}
                                                        method="post"
                                                    >
                                                        <Button size="sm">
                                                            {t(
                                                                'Fulfill & issue',
                                                            )}
                                                        </Button>
                                                    </Form>
                                                )}
                                            {reservation.status ===
                                                'queued' && (
                                                <Form
                                                    action={`/reservations/${reservation.id}/cancel`}
                                                    method="post"
                                                >
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        {t('Cancel')}
                                                    </Button>
                                                </Form>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {reservations.data.length === 0 && (
                                    <tr>
                                        <td
                                            className="px-4 py-8 text-center text-muted-foreground"
                                            colSpan={5}
                                        >
                                            {t('No reservations recorded.')}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={reservations.links} />
                </section>
            </main>
        </>
    );
}
