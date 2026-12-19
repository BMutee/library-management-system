import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatNumber, t } from '@/lib/i18n';

type Member = {
    id: number;
    member_number: string;
    name: string;
    email: string | null;
    phone: string | null;
    status: 'active' | 'suspended';
    active_loans_count: number;
    joined_at: string;
};

type Props = {
    members: {
        data: Member[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    filters: { search: string };
};

export default function Members({ members, filters }: Props) {
    return (
        <>
            <Head title={t('Members')} />
            <main className="mx-auto w-full max-w-[1400px] space-y-7 p-4 md:space-y-8 md:p-8">
                <header>
                    <p className="text-xs font-semibold tracking-[0.18em] text-primary uppercase">
                        {t('Community')}
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                        {t('Members')}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {t('Register members and manage account status.')}
                    </p>
                </header>

                <section className="rounded-2xl border border-border/70 bg-card p-5 shadow-sm md:p-6">
                    <h2 className="mb-5 font-semibold tracking-tight">
                        {t('Register a member')}
                    </h2>
                    <Form
                        action="/members"
                        method="post"
                        className="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">{t('Name')}</Label>
                                    <Input id="name" name="name" required />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="email">
                                        {t('Email (optional)')}
                                    </Label>
                                    <Input
                                        id="email"
                                        name="email"
                                        type="email"
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="phone">
                                        {t('Phone (optional)')}
                                    </Label>
                                    <Input id="phone" name="phone" />
                                    <InputError message={errors.phone} />
                                </div>
                                <div className="md:col-span-2 xl:col-span-3">
                                    <Button disabled={processing}>
                                        {t('Register member')}
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </section>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-card shadow-sm">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border/70 p-4 sm:px-5">
                        <h2 className="font-semibold">
                            {t('Member directory')}
                        </h2>
                        <Form
                            action="/members"
                            method="get"
                            className="flex w-full gap-2 sm:w-auto"
                        >
                            <Input
                                name="search"
                                defaultValue={filters.search}
                                placeholder={t('Search name, number, email')}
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
                                        {t('Member')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Contact')}
                                    </th>
                                    <th className="px-4 py-3 font-semibold">
                                        {t('Active loans')}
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
                                {members.data.map((member) => (
                                    <tr
                                        key={member.id}
                                        className="border-t border-border/60 transition hover:bg-muted/35"
                                    >
                                        <td className="px-4 py-3">
                                            <p className="font-medium">
                                                {member.name}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {member.member_number}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            {member.email ??
                                                member.phone ??
                                                '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {formatNumber(
                                                member.active_loans_count,
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize ${
                                                    member.status === 'active'
                                                        ? 'bg-primary/10 text-primary'
                                                        : 'bg-destructive/10 text-destructive'
                                                }`}
                                            >
                                                {t(member.status)}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap items-start gap-2">
                                                <details>
                                                    <summary className="inline-flex cursor-pointer rounded-md border border-border px-3 py-1.5 text-sm font-medium transition hover:border-primary/40 hover:text-primary">
                                                        {t('Edit member')}
                                                    </summary>
                                                    <Form
                                                        action={`/members/${member.id}`}
                                                        method="patch"
                                                        className="mt-2 grid min-w-64 gap-3 rounded-xl bg-muted/45 p-3"
                                                    >
                                                        {({
                                                            errors,
                                                            processing,
                                                        }) => (
                                                            <>
                                                                <Input
                                                                    name="name"
                                                                    defaultValue={
                                                                        member.name
                                                                    }
                                                                    aria-label={t(
                                                                        'Name',
                                                                    )}
                                                                    required
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.name
                                                                    }
                                                                />
                                                                <Input
                                                                    name="email"
                                                                    type="email"
                                                                    defaultValue={
                                                                        member.email ??
                                                                        ''
                                                                    }
                                                                    aria-label={t(
                                                                        'Email (optional)',
                                                                    )}
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.email
                                                                    }
                                                                />
                                                                <Input
                                                                    name="phone"
                                                                    defaultValue={
                                                                        member.phone ??
                                                                        ''
                                                                    }
                                                                    aria-label={t(
                                                                        'Phone (optional)',
                                                                    )}
                                                                />
                                                                <InputError
                                                                    message={
                                                                        errors.phone
                                                                    }
                                                                />
                                                                <Button
                                                                    size="sm"
                                                                    disabled={
                                                                        processing
                                                                    }
                                                                >
                                                                    {t(
                                                                        'Save changes',
                                                                    )}
                                                                </Button>
                                                            </>
                                                        )}
                                                    </Form>
                                                </details>
                                                <Form
                                                    action={`/members/${member.id}`}
                                                    method="patch"
                                                >
                                                    <input
                                                        type="hidden"
                                                        name="status"
                                                        value={
                                                            member.status ===
                                                            'active'
                                                                ? 'suspended'
                                                                : 'active'
                                                        }
                                                    />
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                    >
                                                        {member.status ===
                                                        'active'
                                                            ? t('Suspend')
                                                            : t('Reactivate')}
                                                    </Button>
                                                </Form>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {members.data.length === 0 && (
                                    <tr>
                                        <td
                                            className="px-4 py-8 text-center text-muted-foreground"
                                            colSpan={5}
                                        >
                                            {t('No members match this search.')}
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={members.links} />
                </section>
            </main>
        </>
    );
}
