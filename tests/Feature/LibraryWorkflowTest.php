<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_initializes_settings_without_creating_library_records(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, LibrarySetting::query()->count());
        $this->assertSame(0, Book::query()->count());
        $this->assertSame(0, Member::query()->count());
        $this->assertSame(0, Loan::query()->count());
        $this->assertSame(0, Reservation::query()->count());
        $this->assertDatabaseCount('users', 0);
    }

    public function test_staff_can_issue_and_return_a_book_without_overdrawing_inventory(): void
    {
        $this->actingAs(User::factory()->create());
        $book = $this->book();
        $member = $this->member();

        $this->post(route('loans.store'), [
            'book_id' => $book->id,
            'member_id' => $member->id,
            'due_at' => now()->addDays(14)->toDateString(),
        ])->assertRedirect(route('loans.index'));

        $this->assertSame(0, $book->fresh()->available_copies);
        $loan = Loan::query()->firstOrFail();

        $this->from(route('loans.index'))
            ->post(route('loans.store'), [
                'book_id' => $book->id,
                'member_id' => $this->member('PL-SECOND')->id,
                'due_at' => now()->addDays(14)->toDateString(),
            ])
            ->assertSessionHasErrors('book_id');
        $this->assertSame(1, Loan::query()->count());

        $this->post(route('loans.return', $loan))->assertRedirect(route('loans.index'));
        $this->assertSame(1, $book->fresh()->available_copies);
        $this->post(route('loans.return', $loan))->assertSessionHasErrors('loan');
        $this->assertSame(1, $book->fresh()->available_copies);
    }

    public function test_library_lending_settings_control_due_dates_and_active_loan_limits(): void
    {
        $this->actingAs(User::factory()->create());
        LibrarySetting::current()->update([
            'loan_period_days' => 7,
            'max_active_loans' => 1,
        ]);
        $firstBook = $this->book();
        $secondBook = $this->book();
        $member = $this->member();

        $this->from(route('loans.index'))
            ->post(route('loans.store'), [
                'book_id' => $firstBook->id,
                'member_id' => $member->id,
                'due_at' => now()->addDays(8)->toDateString(),
            ])
            ->assertSessionHasErrors('due_at');

        $this->post(route('loans.store'), [
            'book_id' => $firstBook->id,
            'member_id' => $member->id,
            'due_at' => now()->addDays(7)->toDateString(),
        ])->assertRedirect(route('loans.index'));

        $this->from(route('loans.index'))
            ->post(route('loans.store'), [
                'book_id' => $secondBook->id,
                'member_id' => $member->id,
                'due_at' => now()->addDays(7)->toDateString(),
            ])
            ->assertSessionHasErrors('member_id');

        $this->assertSame(1, Loan::query()->whereNull('returned_at')->count());
    }

    public function test_staff_can_open_the_dashboard_and_each_management_page(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('dashboard')->has('stats.titles'));
        $this->get(route('books.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('books/index')->has('books.data'));
        $this->get(route('members.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('members/index')->has('members.data'));
        $this->get(route('loans.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('loans/index')->has('loans.data'));
        $this->get(route('reservations.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('reservations/index')->has('reservations.data'));
    }

    public function test_staff_can_add_books_and_members_and_update_member_status(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('books.store'), [
            'title' => 'A New Library Title',
            'author' => 'Test Author',
            'isbn' => 'LMS-NEW-001',
            'category' => 'Fiction',
            'published_year' => 2020,
            'total_copies' => 3,
        ])->assertRedirect(route('books.index'));
        $book = Book::query()->where('isbn', 'LMS-NEW-001')->firstOrFail();
        $this->assertSame(3, $book->available_copies);

        $this->post(route('members.store'), [
            'name' => 'New Library Member',
            'email' => 'new-member@example.invalid',
            'phone' => null,
        ])->assertRedirect(route('members.index'));
        $member = Member::query()->where('email', 'new-member@example.invalid')->firstOrFail();
        $this->assertSame('active', $member->status);
        $this->assertStringStartsWith('PL-', $member->member_number);

        $this->patch(route('members.update', $member), [
            'name' => 'Updated Library Member',
            'email' => 'updated-member@example.invalid',
            'phone' => '+93 700 000 000',
        ])->assertRedirect(route('members.index'));
        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'name' => 'Updated Library Member',
            'email' => 'updated-member@example.invalid',
            'phone' => '+93 700 000 000',
            'status' => 'active',
        ]);

        $this->patch(route('members.update', $member), [
            'status' => 'suspended',
        ])->assertRedirect(route('members.index'));
        $this->assertSame('suspended', $member->fresh()->status);
    }

    public function test_inventory_changes_preserve_active_loan_counts_and_catalog_history(): void
    {
        $this->actingAs(User::factory()->create());
        $book = $this->book(total: 2);
        $member = $this->member();
        foreach ([$member, $this->member('PL-SECOND')] as $borrower) {
            Loan::query()->create([
                'book_id' => $book->id,
                'member_id' => $borrower->id,
                'borrowed_at' => now(),
                'due_at' => now()->addDays(14),
            ]);
        }
        $book->decrement('available_copies', 2);

        $payload = [
            'title' => 'Test Library Book',
            'author' => 'Test Author',
            'isbn' => $book->isbn,
            'category' => 'Test',
            'published_year' => 2024,
            'total_copies' => 1,
        ];
        $this->from(route('books.index'))
            ->put(route('books.update', $book), $payload)
            ->assertSessionHasErrors('total_copies');

        $this->put(route('books.update', $book), [...$payload, 'total_copies' => 4])
            ->assertRedirect(route('books.index'));
        $this->assertSame(2, $book->fresh()->available_copies);

        $this->from(route('books.index'))
            ->delete(route('books.destroy', $book))
            ->assertSessionHasErrors('book');
        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_reservations_are_fulfilled_in_fifo_order_and_block_direct_checkout(): void
    {
        $this->actingAs(User::factory()->create());
        $book = $this->book(total: 2);
        $firstMember = $this->member('PL-FIRST');
        $secondMember = $this->member('PL-SECOND');

        $this->post(route('reservations.store'), [
            'book_id' => $book->id,
            'member_id' => $firstMember->id,
        ])->assertRedirect(route('reservations.index'));
        $first = Reservation::query()->firstOrFail();

        $this->travel(1)->hours();
        $this->post(route('reservations.store'), [
            'book_id' => $book->id,
            'member_id' => $secondMember->id,
        ])->assertRedirect(route('reservations.index'));
        $second = Reservation::query()->where('id', '!=', $first->id)->firstOrFail();

        $this->from(route('loans.index'))
            ->post(route('loans.store'), [
                'book_id' => $book->id,
                'member_id' => $firstMember->id,
                'due_at' => now()->addDays(14)->toDateString(),
            ])
            ->assertSessionHasErrors('book_id');

        $this->post(route('reservations.fulfill', $second))->assertSessionHasErrors('reservation');
        $this->assertSame(0, Loan::query()->count());
        $this->post(route('reservations.fulfill', $first))->assertRedirect(route('reservations.index'));
        $this->assertDatabaseHas('loans', ['book_id' => $book->id, 'member_id' => $firstMember->id]);
        $this->assertSame(1, $book->fresh()->available_copies);
        $this->post(route('reservations.fulfill', $second))->assertRedirect(route('reservations.index'));
        $this->assertDatabaseHas('loans', ['book_id' => $book->id, 'member_id' => $secondMember->id]);
        $this->assertSame(0, $book->fresh()->available_copies);
    }

    public function test_suspended_members_cannot_borrow_or_reserve(): void
    {
        $this->actingAs(User::factory()->create());
        $book = $this->book();
        $member = $this->member(status: 'suspended');
        $payload = ['book_id' => $book->id, 'member_id' => $member->id];

        $this->from(route('loans.index'))
            ->post(route('loans.store'), $payload + ['due_at' => now()->addDays(14)->toDateString()])
            ->assertSessionHasErrors('member_id');
        $this->from(route('reservations.index'))
            ->post(route('reservations.store'), $payload)
            ->assertSessionHasErrors('member_id');

        $this->assertSame(0, Loan::query()->count());
        $this->assertSame(0, Reservation::query()->count());
        $this->assertSame(1, $book->fresh()->available_copies);
    }

    private function book(int $total = 1): Book
    {
        return Book::query()->create([
            'title' => 'Test Library Book',
            'author' => 'Test Author',
            'isbn' => 'TEST-'.fake()->unique()->numerify('######'),
            'category' => 'Test',
            'published_year' => 2024,
            'total_copies' => $total,
            'available_copies' => $total,
        ]);
    }

    private function member(string $number = 'PL-TEST', string $status = 'active'): Member
    {
        return Member::query()->create([
            'member_number' => $number,
            'name' => 'Test Member',
            'email' => null,
            'phone' => null,
            'status' => $status,
            'joined_at' => today(),
        ]);
    }
}
