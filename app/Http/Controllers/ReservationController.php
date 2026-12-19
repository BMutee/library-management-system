<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('reservations/index', [
            'reservations' => Reservation::query()
                ->with(['book:id,title,available_copies', 'member:id,name,member_number'])
                ->orderByRaw("CASE WHEN status = 'queued' THEN 0 ELSE 1 END")
                ->orderBy('reserved_at')
                ->paginate(15),
            'books' => Book::query()->orderBy('title')->get(['id', 'title', 'available_copies']),
            'members' => Member::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'member_number']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'member_id' => ['required', 'integer', 'exists:members,id'],
        ]);

        DB::transaction(function () use ($data): void {
            $member = Member::query()->whereKey($data['member_id'])->lockForUpdate()->firstOrFail();
            if ($member->status !== 'active') {
                throw ValidationException::withMessages(['member_id' => __('Suspended members cannot make reservations.')]);
            }

            $book = Book::query()->whereKey($data['book_id'])->lockForUpdate()->firstOrFail();
            $existing = Reservation::query()
                ->where('book_id', $book->id)
                ->where('member_id', $member->id)
                ->where('status', 'queued')
                ->exists();
            if ($existing) {
                throw ValidationException::withMessages([
                    'member_id' => __('This member already has an active reservation for the title.'),
                ]);
            }

            Reservation::query()->create([
                ...$data,
                'status' => 'queued',
                'reserved_at' => now(),
            ]);
        });

        return $this->successRedirect('reservations.index', 'Reservation added to the queue.');
    }

    public function fulfill(Reservation $reservation, Request $request): RedirectResponse
    {
        DB::transaction(function () use ($reservation, $request): void {
            $locked = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'queued') {
                throw ValidationException::withMessages(['reservation' => __('Only queued reservations can be fulfilled.')]);
            }

            $book = Book::query()->whereKey($locked->book_id)->lockForUpdate()->firstOrFail();
            $member = Member::query()->whereKey($locked->member_id)->lockForUpdate()->firstOrFail();
            $settings = LibrarySetting::current();
            $firstQueued = Reservation::query()
                ->where('book_id', $book->id)
                ->where('status', 'queued')
                ->orderBy('reserved_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($firstQueued?->id !== $locked->id) {
                throw ValidationException::withMessages(['reservation' => __('Reservations must be fulfilled in queue order.')]);
            }
            if ($member->status !== 'active') {
                throw ValidationException::withMessages(['reservation' => __('Suspended members cannot borrow books.')]);
            }
            if ($member->loans()->whereNull('returned_at')->count() >= $settings->max_active_loans) {
                throw ValidationException::withMessages(['reservation' => __('This member has reached the active loan limit.')]);
            }
            if ($book->available_copies < 1) {
                throw ValidationException::withMessages(['reservation' => __('No copies are currently available.')]);
            }

            Loan::query()->create([
                'book_id' => $book->id,
                'member_id' => $member->id,
                'issued_by' => $request->user()->id,
                'borrowed_at' => now(),
                'due_at' => now()->addDays($settings->loan_period_days),
            ]);
            $book->decrement('available_copies');
            $locked->update(['status' => 'fulfilled', 'fulfilled_at' => now()]);
        });

        return $this->successRedirect('reservations.index', 'Reservation fulfilled and loan issued.');
    }

    public function cancel(Reservation $reservation): RedirectResponse
    {
        DB::transaction(function () use ($reservation): void {
            $locked = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'queued') {
                throw ValidationException::withMessages(['reservation' => __('This reservation can no longer be cancelled.')]);
            }

            $locked->update(['status' => 'cancelled']);
        });

        return $this->successRedirect('reservations.index', 'Reservation cancelled.');
    }
}
