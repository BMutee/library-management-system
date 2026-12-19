<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function index(): Response
    {
        $settings = LibrarySetting::current();

        return Inertia::render('loans/index', [
            'loans' => Loan::query()
                ->with(['book:id,title', 'member:id,name,member_number'])
                ->latest('borrowed_at')
                ->paginate(15),
            'books' => Book::query()->where('available_copies', '>', 0)->orderBy('title')->get(['id', 'title', 'available_copies']),
            'members' => Member::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'member_number']),
            'loanPeriodDays' => $settings->loan_period_days,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $settings = LibrarySetting::current();
        $data = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'due_at' => ['required', 'date', 'after:today', 'before_or_equal:'.now()->addDays($settings->loan_period_days)->toDateString()],
        ]);

        DB::transaction(function () use ($request, $data, $settings): void {
            $book = Book::query()->whereKey($data['book_id'])->lockForUpdate()->firstOrFail();
            $member = Member::query()->whereKey($data['member_id'])->lockForUpdate()->firstOrFail();

            if ($member->status !== 'active') {
                throw ValidationException::withMessages(['member_id' => __('Suspended members cannot borrow books.')]);
            }
            if ($member->loans()->whereNull('returned_at')->count() >= $settings->max_active_loans) {
                throw ValidationException::withMessages(['member_id' => __('This member has reached the active loan limit.')]);
            }
            if ($book->available_copies < 1) {
                throw ValidationException::withMessages(['book_id' => __('No copies of this title are currently available.')]);
            }
            if ($book->reservations()->where('status', 'queued')->exists()) {
                throw ValidationException::withMessages(['book_id' => __('This title has queued reservations. Fulfill them from the reservations page first.')]);
            }

            Loan::query()->create([
                'book_id' => $book->id,
                'member_id' => $member->id,
                'issued_by' => $request->user()->id,
                'borrowed_at' => now(),
                'due_at' => $data['due_at'],
            ]);
            $book->decrement('available_copies');
        });

        return $this->successRedirect('loans.index', 'Loan issued.');
    }

    public function return(Loan $loan): RedirectResponse
    {
        DB::transaction(function () use ($loan): void {
            $lockedLoan = Loan::query()->whereKey($loan->id)->lockForUpdate()->firstOrFail();
            if ($lockedLoan->returned_at !== null) {
                throw ValidationException::withMessages(['loan' => __('This loan has already been returned.')]);
            }

            $book = Book::query()->whereKey($lockedLoan->book_id)->lockForUpdate()->firstOrFail();
            $lockedLoan->update(['returned_at' => now()]);
            $book->increment('available_copies');
        });

        return $this->successRedirect('loans.index', 'Book returned.');
    }
}
