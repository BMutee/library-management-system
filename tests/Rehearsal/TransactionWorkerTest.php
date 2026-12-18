<?php

namespace Tests\Rehearsal;

use App\Business\BusinessCommand;
use App\Business\Procedure as P;
use App\Business\ReportQuery;
use App\BusinessIdentity\CredentialReference as Ref;
use App\Infrastructure\BusinessDatabase as B;
use App\Models\StaffBinding;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TransactionWorkerTest extends TestCase
{
    use RefreshDatabase;

    public const DIR = 'D:/LibraCoreIntegration/LC027-';

    public function test_isolated_worker(): void
    {
        if (getenv('LC027_REHEARSAL') !== 'verified' || getenv('LIBRARY_DB_TEST_OPT_IN') !== 'phase023') {
            $this->markTestSkipped();
        }
        app(B\BusinessDatabaseConfig::class)->validate();
        $this->assertSame(':memory:', app('db')->connection()->getDatabaseName());
        $this->assertSame('00df02eeb55da018896145d119ef67b797e5c84a43abeeb5627596c72bde5a47', hash_file('sha256', 'D:/LibraCoreIntegration/fixture027.json'));
        while (($line = fgets(STDIN)) !== false) {
            [$case,$sync] = explode(' ', trim($line));
            putenv('LC027_CASE='.$case);
            putenv('LC027_BARRIER='.$sync);
            app('db')->connection('sqlite')->table('staff_bindings')->delete();
            $this->work($case);
        }
    }

    private function work(string $case): void
    {
        [$ref,$p,$args] = $this->task($case);
        $file = self::DIR.$case;
        $this->assertFileDoesNotExist($file.'.started');
        fclose(fopen($file.'.started', 'x'));
        $user = User::factory()->create();
        $binding = StaffBinding::forceCreate(['user_id' => $user->id, 'credential_ref' => $ref->value, 'staff_id' => $ref->expectedStaffId(), 'expected_role' => $ref->identity()->role(), 'status' => 'active']);
        $this->actingAs($user);
        $guard = new class extends B\DatabaseEnvironmentGuard
        {
            public \WeakReference $handle;

            public int $id;

            public int $calls = 0;

            public function verify(\PDO $pdo, B\BusinessConnectionIdentity $identity, int $limit): int
            {
                $this->id = parent::verify($pdo, $identity, $limit);
                $this->handle = \WeakReference::create($pdo);
                if (in_array(getenv('LC027_CASE'), ['before', 'beforeFixed'], true)) {
                    throw new B\BusinessDatabaseException(B\Failure::Unavailable);
                }
                $pdo->exec(getenv('LC027_CASE') === 'timeout' ? 'SET SESSION innodb_lock_wait_timeout=2' : 'SET SESSION innodb_lock_wait_timeout=15');
                $pdo->setAttribute(\PDO::ATTR_STATEMENT_CLASS, [BarrierStatement::class, [$this]]);

                return $this->id;
            }
        };
        app()->instance(B\DatabaseEnvironmentGuard::class, $guard);
        $entry = ['case' => $case, 'actor' => $ref->expectedStaffId(), 'procedure' => $p->value];
        try {
            if ($case === 'revoked') {
                $binding->revoke();
            }
            $result = $p->report() ? ReportQuery::fetch($p, $args) : BusinessCommand::run($p, $args + ['reference' => 'LC027-'.$case]);
            $entry += ['outcome' => $result->outcome()?->value ?? 'read', 'row' => $result->rows[0] ?? null, 'ms' => $result->milliseconds, 'context' => $result->context?->metadata()];
        } catch (B\BusinessDatabaseException $e) {
            $entry += ['outcome' => $e->outcome->value, 'reason' => $e->reason->name, 'diagnostics' => $e->diagnostics(), 'rollback' => $e->confirmedRollback(), 'context' => $e->context?->metadata(), 'provider' => $e->credentialStage];
        } catch (AuthorizationException) {
            $entry += ['outcome' => 'before_dispatch', 'reason' => 'gate'];
        }
        $entry += ['id' => $guard->id ?? null, 'attempts' => $guard->calls, 'disposed' => ! isset($guard->handle) || $guard->handle->get() === null];
        file_put_contents($file.'.tmp', json_encode($entry, JSON_THROW_ON_ERROR));
        rename($file.'.tmp', $file.'.json');
        $this->assertTrue($entry['disposed']);
        $this->assertLessThanOrEqual(1, $guard->calls);
    }

    private function task(string $case): array
    {
        $issue = fn ($member, $copy) => ['member_id' => (string) $member, 'copy_id' => (string) $copy, 'branch_id' => '2'];
        $return = fn ($loan) => ['loan_id' => (string) $loan, 'branch_id' => '2'];
        $reserve = fn ($member, $edition) => ['member_id' => (string) $member, 'edition_id' => (string) $edition, 'branch_id' => '2'];
        $previous = fn ($name, $key) => json_decode(file_get_contents(self::DIR.$name.'.json'), true, flags: JSON_THROW_ON_ERROR)['row'][$key];
        $pay = fn ($i, $amount, $receipt) => ['member_id' => (string) (25 + $i), 'fine_id' => $previous('late'.$i, 'fine_id'), 'amount' => $amount, 'method' => 'cash', 'receipt' => 'LC027-'.$receipt];
        $queue = fn ($id) => ['edition_id' => (string) $id, 'branch_id' => '2'];

        return match ($case) {
            'defer' => [Ref::Librarian, P::ReportMaintenanceDeferrals, ['limit' => 10]],
            'same1' => [Ref::Admin, P::IssueBook, $issue(20, 37)],
            'same2' => [Ref::Librarian, P::IssueBook, $issue(21, 37)],
            'limit1' => [Ref::Admin, P::IssueBook, $issue(22, 38)],
            'limit2' => [Ref::Librarian, P::IssueBook, $issue(22, 39)],
            'reserve1' => [Ref::Admin, P::CreateReservation, $reserve(23, 45)],
            'reserve2' => [Ref::Librarian, P::CreateReservation, $reserve(24, 45)],
            'allocate' => [Ref::Admin, P::AllocateReservation, $queue(46)],
            'borrow' => [Ref::Librarian, P::IssueBook, $issue(23, 41)],
            'renewFresh' => [Ref::Librarian, P::RenewLoan, ['loan_id' => '21']],
            'renew' => [Ref::Librarian, P::RenewLoan, ['loan_id' => '17']],
            'return' => [Ref::Admin, P::ReturnBook, $return(17)],
            'late1','late2','late3' => [Ref::Librarian, P::ReturnBook, $return(17 + (int) substr($case, -1))],
            'first','replay' => [Ref::Finance, P::RecordPayment, $pay(1, '1.25', 'first')],
            'conflict' => [Ref::Finance, P::RecordPayment, $pay(1, '1.26', 'first')],
            'over' => [Ref::Finance, P::RecordPayment, $pay(1, '4.76', 'over')],
            'pay1' => [Ref::Admin, P::RecordPayment, $pay(1, '3.00', 'race1')],
            'pay2' => [Ref::Finance, P::RecordPayment, $pay(1, '3.00', 'race2')],
            'dup1' => [Ref::Admin, P::RecordPayment, $pay(2, '2.10', 'dup')],
            'dup2' => [Ref::Finance, P::RecordPayment, $pay(2, '2.10', 'dup')],
            'lostPayment' => [Ref::Finance, P::RecordPayment, $pay(3, '1.75', 'lost')],
            'timeout' => [Ref::Librarian, P::IssueBook, $issue(29, 46)],
            'deadlock' => [Ref::Librarian, P::IssueBook, $issue(30, 47)],
            'atomic' => [Ref::Librarian, P::IssueBook, $issue(32, 48)],
            'transfer' => [Ref::Catalog, P::TransferBookCopy, ['copy_id' => '49', 'source_branch_id' => '2', 'destination_branch_id' => '1', 'destination_shelf' => 'S']],
            'condition' => [Ref::Catalog, P::UpdateCopyCondition, ['copy_id' => '50', 'new_condition' => 'repair']],
            'create' => [Ref::Admin, P::CreateReservation, $reserve(34, 56)],
            'cancel' => [Ref::Librarian, P::CancelReservation, ['reservation_id' => $previous('create', 'reservation_id')]],
            'expire' => [Ref::Librarian, P::ExpireReservations, $queue(57)],
            'noop' => [Ref::Librarian, P::ExpireReservations, $queue(57)],
            'lost' => [Ref::Admin, P::IssueBook, $issue(37, 54)],
            'malformed' => [Ref::Admin, P::IssueBook, $issue(38, 55)],
            'during','before','beforeFixed','revoked' => [Ref::Librarian, P::IssueBook, $issue(39, 56)],
            'policy' => [Ref::Admin, P::CreateBorrowingPolicy, ['type_id' => '4', 'expected_version' => 1, 'max_open_loans' => 4, 'loan_days' => 14, 'max_renewals' => 1, 'hold_hours' => 24, 'daily_rate' => '1.25', 'fine_cap' => null]],
            'register' => [Ref::Admin, P::RegisterMember, ['type_id' => '4', 'linked_user_id' => null, 'card_number' => 'LC027-card', 'display_name' => 'LC027 synthetic', 'email' => null, 'phone' => null, 'valid_from' => '2026-01-01T00:00:00.000000Z', 'valid_until' => '2027-12-31T00:00:00.000000Z']],
            'suspend' => [Ref::Librarian, P::SuspendMember, ['member_id' => $previous('register', 'member_id')]],
            'reactivate' => [Ref::Admin, P::ReactivateMember, ['member_id' => $previous('register', 'member_id')]],
            'edition' => [Ref::Catalog, P::SaveBookEdition, ['edition_id' => null, 'book_id' => '3', 'publisher_id' => null, 'language_id' => '1', 'title' => 'LC027 additional edition', 'edition_statement' => null, 'isbn' => null, 'year' => 2026]],
            'snapshot' => [Ref::Reader, P::ReportLibrarySnapshot, ['as_of' => gmdate('Y-m-d\TH:i:s.000000\Z', time() - 2)]],
        };
    }
}

final class BarrierStatement extends \PDOStatement
{
    protected function __construct(private object $guard) {}

    private function business(): bool
    {
        return str_starts_with($this->queryString, 'CALL ') && ! str_contains($this->queryString, 'sp_get_current_staff_identity');
    }

    public function execute(?array $params = null): bool
    {
        if (! $this->business()) {
            return parent::execute($params);
        }
        $case = getenv('LC027_CASE');
        if (getenv('LC027_BARRIER') === 'yes') {
            $file = TransactionWorkerTest::DIR.$case;
            file_put_contents($file.'.ready', (string) $this->guard->id);
            $deadline = hrtime(true) + 30000000000;
            while (! is_file($file.'.go')) {
                if (hrtime(true) > $deadline) {
                    throw new \RuntimeException('Barrier expired.');
                }
                usleep(10000);
            }
        }
        $this->guard->calls++;
        $ok = parent::execute($params);
        if ($case === 'lostPayment') {
            $e = new \PDOException('Injected response loss');
            $e->errorInfo = ['HY000', 2013];
            throw $e;
        }

        return $ok;
    }

    public function fetch(int $mode = \PDO::FETCH_DEFAULT, int $orientation = \PDO::FETCH_ORI_NEXT, int $offset = 0): mixed
    {
        $row = parent::fetch($mode, $orientation, $offset);
        if ($this->business() && $row !== false) {
            if (getenv('LC027_CASE') === 'lost') {
                $e = new \PDOException('Injected fetch loss');
                $e->errorInfo = ['HY000', 2013];
                throw $e;
            }
            if (getenv('LC027_CASE') === 'malformed') {
                $row['loan_id'] = 'bad';
            }
        }

        return $row;
    }
}
