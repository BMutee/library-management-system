<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        return Inertia::render('books/index', [
            'books' => Book::query()
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%");
                }))
                ->orderBy('title')
                ->paginate(12)
                ->withQueryString(),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:40', 'unique:books,isbn'],
            'category' => ['required', 'string', 'max:100'],
            'published_year' => ['nullable', 'integer', 'between:1000,'.now()->year],
            'total_copies' => ['required', 'integer', 'between:1,10000'],
        ]);

        $data['available_copies'] = $data['total_copies'];
        Book::query()->create($data);

        return $this->successRedirect('books.index', 'Book added to the catalog.');
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:40', Rule::unique('books', 'isbn')->ignore($book->id)],
            'category' => ['required', 'string', 'max:100'],
            'published_year' => ['nullable', 'integer', 'between:1000,'.now()->year],
            'total_copies' => ['required', 'integer', 'between:1,10000'],
        ]);

        $checkedOut = $book->total_copies - $book->available_copies;
        if ($data['total_copies'] < $checkedOut) {
            throw ValidationException::withMessages([
                'total_copies' => __('Total copies cannot be lower than the number currently on loan.'),
            ]);
        }

        $data['available_copies'] = $data['total_copies'] - $checkedOut;
        $book->update($data);

        return $this->successRedirect('books.index', 'Book details updated.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        if ($book->loans()->exists() || $book->reservations()->exists()) {
            throw ValidationException::withMessages([
                'book' => __('Books with loan or reservation history cannot be deleted.'),
            ]);
        }

        $book->delete();

        return $this->successRedirect('books.index', 'Book removed from the catalog.');
    }
}
