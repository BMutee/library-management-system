<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        return Inertia::render('members/index', [
            'members' => Member::query()
                ->withCount(['loans as active_loans_count' => fn ($query) => $query->whereNull('returned_at')])
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('member_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                }))
                ->orderBy('name')
                ->paginate(12)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:members,email'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        do {
            $number = 'PL-'.Str::upper(Str::random(8));
        } while (Member::query()->where('member_number', $number)->exists());

        Member::query()->create([
            ...$data,
            'member_number' => $number,
            'status' => 'active',
            'joined_at' => today(),
        ]);

        return $this->successRedirect('members.index', 'Member registered.');
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', Rule::unique('members', 'email')->ignore($member->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'status' => ['sometimes', 'required', Rule::in(['active', 'suspended'])],
        ]);

        $member->update($data);

        return $this->successRedirect('members.index', 'Member details updated.');
    }
}
