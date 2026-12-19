<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Book;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('dashboard', [
            'libraryName' => LibrarySetting::current()->library_name,
            'stats' => [
                'titles' => Book::query()->count(),
                'members' => Member::query()->count(),
                'activeLoans' => Loan::query()->whereNull('returned_at')->count(),
                'overdueLoans' => Loan::query()->whereNull('returned_at')->where('due_at', '<', now())->count(),
                'reservations' => Reservation::query()->where('status', 'queued')->count(),
            ],
            'overdue' => Loan::query()
                ->with(['book:id,title', 'member:id,name,member_number'])
                ->whereNull('returned_at')
                ->where('due_at', '<', now())
                ->orderBy('due_at')
                ->limit(5)
                ->get(['id', 'book_id', 'member_id', 'due_at']),
            'canManage' => $request->user()?->role === UserRole::Admin,
        ]);
    }
}
