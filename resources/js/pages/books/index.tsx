import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatNumber, t } from '@/lib/i18n';

type Book = {
    id: number;
    title: string;
    author: string;
    isbn: string | null;
    category: string;
    published_year: number | null;
    total_copies: number;
    available_copies: number;
};

type Props = {
    books: {
        data: Book[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: { search: string };
};

export default function Books({ books, filters }: Props) {
    return (
        <>
            <Head title={t('Catalog')} />
            <main className="mx-auto w-full max-w-[1400px] space-y-7 p-4 md:space-y-8 md:p-8">
                <header>
                    <p className="text-xs font-semibold tracking-[0.18em] text-primary uppercase">
                        {t('Collection')}
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                        {t('Book catalog')}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {t('Manage titles and available copies.')}
                    </p>
                </header>

                <section className="rounded-2xl border border-border/70 bg-card p-5 shadow-sm md:p-6">
                    <h2 className="mb-5 font-semibold tracking-tight">
                        {t('Add a title')}
                    </h2>
                    <Form
                        action="/books"
                        method="post"
                        className="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="title">{t('Title')}</Label>
                                    <Input id="title" name="title" required />
                                    <InputError message={errors.title} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="author">
                                        {t('Author')}
                                    </Label>
                                    <Input id="author" name="author" required />
                                    <InputError message={errors.author} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="isbn">
                                        {t('ISBN / inventory code')}
                                    </Label>
                                    <Input id="isbn" name="isbn" />
                                    <InputError message={errors.isbn} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="category">
                                        {t('Category')}
                                    </Label>
                                    <Input
                                        id="category"
                                        name="category"
                                        required
                                    />
                                    <InputError message={errors.category} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="published_year">
                                        {t('Publication year')}
                                    </Label>
                                    <Input
                                        id="published_year"
                                        name="published_year"
                                        type="number"
                                        min="1000"
                                        max={new Date().getFullYear()}
                                    />
                                    <InputError
                                        message={errors.published_year}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="total_copies">
                                        {t('Copies')}
                                    </Label>
                                    <Input
                                        id="total_copies"
                                        name="total_copies"
                                        type="number"
                                        min="1"
                                        defaultValue="1"
                                        required
                                    />
                                    <InputError message={errors.total_copies} />
                                </div>
                                <div className="md:col-span-2 xl:col-span-3">
                                    <Button disabled={processing}>
                                        {t('Add book')}
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </section>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-card shadow-sm">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border/70 p-4 sm:px-5">
                        <h2 className="font-semibold">
                            {t('Catalog')} ({formatNumber(books.data.length)}{' '}
                            {t('shown')})
                        </h2>
                        <Form
                            action="/books"
                            method="get"
                            className="flex w-full gap-2 sm:w-auto"
                        >
                            <Input
                                name="search"
                                defaultValue={filters.search}
                                placeholder={t('Search title, author, ISBN')}
                                className="min-w-0 sm:w-64"
                            />
                            <Button variant="outline" className="shrink-0">
                                {t('Search')}
                            </Button>
                        </Form>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/55 text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Title')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Author')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Category')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Inventory')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('ISBN')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Manage')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {books.data.map((book) => (
                                    <tr
                                        key={book.id}
                                        className="border-t border-border/60 transition hover:bg-muted/35"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            {book.title}
                                        </td>
                                        <td className="px-4 py-3">
                                            {book.author}
                                        </td>
                                        <td className="px-4 py-3">
                                            {book.category}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${
                                                    book.available_copies > 0
                                                        ? 'bg-primary/10 text-primary'
                                                        : 'bg-amber-500/10 text-amber-800 dark:text-amber-300'
                                                }`}
                                            >
                                                {formatNumber(
                                                    book.available_copies,
                                                )}{' '}
                                                {t('of')}{' '}
                                                {formatNumber(
                                                    book.total_copies,
                                                )}{' '}
                                                {t('available')}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3">
                                            {book.isbn ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <details>
                                                <summary className="inline-flex cursor-pointer rounded-full border border-border px-3 py-1.5 text-xs font-semibold transition hover:border-primary/40 hover:text-primary">
                                                    {t('Edit / remove')}
                                                </summary>
                                                <div className="min-w-64 space-y-4 rounded-xl bg-muted/45 p-3">
                                                    <Form
                                                        action={`/books/${book.id}`}
                                                        method="put"
                                                        className="grid gap-3"
                                                    >
                                                        {({
                                                            errors,
                                                            processing,
                                                        }) => (
                                                            <>
                                                                <Input
                                                                    name="title"
                                                                    defaultValue={
                                                                        book.title
                                                                    }
                                                                    aria-label={t(
                                                                        'Title',
                                                                    )}
                                                                    required
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.title
                                                                    }
                                                                />
                                                                <Input
                                                                    name="author"
                                                                    defaultValue={
                                                                        book.author
                                                                    }
                                                                    aria-label={t(
                                                                        'Author',
                                                                    )}
                                                                    required
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.author
                                                                    }
                                                                />
                                                                <Input
                                                                    name="isbn"
                                                                    defaultValue={
                                                                        book.isbn ??
                                                                        ''
                                                                    }
                                                                    aria-label={t(
                                                                        'ISBN or inventory code',
                                                                    )}
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.isbn
                                                                    }
                                                                />
                                                                <Input
                                                                    name="category"
                                                                    defaultValue={
                                                                        book.category
                                                                    }
                                                                    aria-label={t(
                                                                        'Category',
                                                                    )}
                                                                    required
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.category
                                                                    }
                                                                />
                                                                <Input
                                                                    name="published_year"
                                                                    type="number"
                                                                    defaultValue={
                                                                        book.published_year ??
                                                                        ''
                                                                    }
                                                                    aria-label={t(
                                                                        'Publication year',
                                                                    )}
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.published_year
                                                                    }
                                                                />
                                                                <Input
                                                                    name="total_copies"
                                                                    type="number"
                                                                    min="1"
                                                                    defaultValue={
                                                                        book.total_copies
                                                                    }
                                                                    aria-label={t(
                                                                        'Total copies',
                                                                    )}
                                                                    required
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.total_copies
                                                                    }
                                                                />
                                                                <Button
                                                                    disabled={
                                                                        processing
                                                                    }
                                                                    variant="outline"
                                                                >
                                                                    {t(
                                                                        'Save changes',
                                                                    )}
                                                                </Button>
                                                            </>
                                                        )}
                                                    </Form>
                                                    <Form
                                                        action={`/books/${book.id}`}
                                                        method="delete"
                                                    >
                                                        {({
                                                            errors,
                                                            processing,
                                                        }) => (
                                                            <div className="space-y-2">
                                                                <InputError
                                                                    message={
                                                                        errors.book
                                                                    }
                                                                />
                                                                <Button
                                                                    type="submit"
                                                                    variant="destructive"
                                                                    disabled={
                                                                        processing
                                                                    }
                                                                    onClick={(
                                                                        event,
                                                                    ) => {
                                                                        if (
                                                                            !window.confirm(
                                                                                t(
                                                                                    'Remove "{title}" from the catalog?',
                                                                                    {
                                                                                        title: book.title,
                                                                                    },
                                                                                ),
                                                                            )
                                                                        ) {
                                                                            event.preventDefault();
                                                                        }
                                                                    }}
                                                                >
                                                                    {t(
                                                                        'Remove book',
                                                                    )}
                                                                </Button>
                                                            </div>
                                                        )}
                                                    </Form>
                                                </div>
                                            </details>
                                        </td>
                                    </tr>
                                ))}
                                {books.data.length === 0 && (
                                    <tr>
                                        <td
                                            className="px-4 py-8 text-center text-muted-foreground"
                                            colSpan={6}
                                        >
                                            {t('No books match this search.')}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={books.links} />
                </section>
            </main>
        </>
    );
}
