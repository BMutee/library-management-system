<?php

namespace Tests\Integration;

use App\Business\BusinessCommand;
use App\Business\Procedure as P;
use App\Business\ReportQuery;
use App\Business\View;
use App\Business\ViewQuery;
use App\BusinessIdentity\CredentialReference as Ref;
use App\BusinessIdentity\StaffVerifier;
use App\Infrastructure\BusinessDatabase as B;
use App\Models\StaffBinding;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProcedureTest extends TestCase
{
    use RefreshDatabase;

    private const HOME = 'D:/LibraCoreIntegration/';

    private const ROLES = [Ref::Admin, Ref::Librarian, Ref::Finance, Ref::Catalog, Ref::Reader, Ref::Audit];

    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('LIBRARY_DB_TEST_OPT_IN') !== 'phase023') {
            $this->markTestSkipped('Explicit isolated integration required.');
        }
        app(B\BusinessDatabaseConfig::class)->validate();
        $this->assertSame(':memory:', app('db')->connection()->getDatabaseName());
    }

    private function login(Ref $ref): void
    {
        if (! isset($this->users[$ref->name])) {
            $user = User::factory()->create();
            StaffBinding::forceCreate(['user_id' => $user->id, 'credential_ref' => $ref->value, 'staff_id' => $ref->expectedStaffId(),
                'expected_role' => $ref->identity()->role(), 'status' => 'active']);
            $this->users[$ref->name] = $user;
        }
        $this->actingAs($this->users[$ref->name]);
    }

    private function inputs(P $p): array
    {
        $args = [];
        foreach ($p->contract()['inputs'] as $key => $type) {
            if ($key === 'staff_id') {
                continue;
            }
            $args[$key] = match ($key) {
                'reference' => 'LC026-denial','receipt' => 'LC026-test','limit' => 50,'offset' => 0,'horizon_days' => 30,
                'start_at','valid_from' => gmdate('Y-m-d\TH:i:s.000000\Z', time() - 86400 * 40),
                'end_at','as_of' => gmdate('Y-m-d\TH:i:s.000000\Z', time() - 2),
                'valid_until' => gmdate('Y-m-d\TH:i:s.000000\Z', time() + 86400 * 20),
                'method' => 'cash','amount','daily_rate' => '1.25','new_condition' => 'repair',
                'max_open_loans','max_renewals','expected_version','loan_days','hold_hours' => 1,
                'title','display_name','card_number' => 'LC026',
                default => str_ends_with($type, '?') ? null : '18446744073709551615'
            };
        }

        return $args;
    }

    public function test_six_restricted_read_scopes(): void
    {
        foreach (self::ROLES as $ref) {
            $this->login($ref);
            $proof = app(StaffVerifier::class)->inspect($ref);
            $this->assertTrue($proof->grantsMatch);
            $this->assertSame($ref->expectedStaffId(), $proof->staffId);
            [$view, $report] = match ($ref) {
                Ref::Audit => [View::AuditInspection, P::ReportSystemAudit],
                Ref::Finance => [View::FinancialSummary, P::ReportFinancialSummary],
                Ref::Librarian => [View::LibraryCatalog, P::ReportOverdueLoans],
                default => [View::LibraryCatalog, P::ReportPopularBooks],
            };
            $this->assertIsArray(ViewQuery::page($view)->rows);
            $this->assertIsArray(ReportQuery::fetch($report, $this->inputs($report))->rows);
            $this->assertSame('sqlite', config('database.default'));
        }
    }

    public function test_preserved_read_workflows(): void
    {
        $this->login(Ref::Admin);
        foreach ([View::LibraryCatalog, View::AvailableInventory, View::MemberDirectory] as $view) {
            $this->assertNotEmpty(ViewQuery::page($view)->rows);
        }
        $period = ['start_at' => '2026-12-01T00:00:00.000000Z', 'end_at' => '2026-12-14T23:59:59.000000Z', 'branch_id' => null];
        $this->assertNotEmpty(ReportQuery::fetch(P::ReportCirculationTrends, $period)->rows);

        $this->login(Ref::Finance);
        $rows = ReportQuery::fetch(P::ReportFinancialSummary, $period + ['as_of' => $period['end_at']])->rows;
        foreach (['assessed' => '48.00', 'collected' => '26.60', 'outstanding' => '21.40'] as $field => $expected) {
            $total = array_reduce($rows, fn ($sum, $row) => bcadd($sum, $row[$field], 2), '0.00');
            $this->assertSame($expected, $total);
        }
        $this->expectException(AuthorizationException::class);
        ViewQuery::page(View::AuditInspection);
    }

    public function test_reports_and_denials(): void
    {
        $inventory = json_decode(file_get_contents(base_path('../docs/phase-02/inventory.json')), true, flags: JSON_THROW_ON_ERROR);
        $evidence = [];
        $errors = [];
        $denials = $reports = 0;
        foreach (self::ROLES as $ref) {
            $this->login($ref);
            $role = $ref->identity()->role();
            $negative = [];
            foreach (P::cases() as $p) {
                $allowed = (bool) array_filter($inventory['grants'][$role], fn ($line) => str_contains($line, 'EXECUTE ON PROCEDURE `library_db`.`'.$p->value.'`'));
                if ($allowed && ! $p->report()) {
                    continue;
                }
                try {
                    $result = $p->report() ? ReportQuery::fetch($p, $this->inputs($p)) : BusinessCommand::run($p, $this->inputs($p));
                    $this->assertTrue($allowed);
                    json_encode($result, JSON_THROW_ON_ERROR);
                    $evidence[$role][$p->value] = ['rows' => count($result->rows), 'ms' => $result->milliseconds];
                    $reports++;
                } catch (AuthorizationException) {
                    $this->assertFalse($allowed);
                    $negative[] = $p;
                    $denials++;
                } catch (B\BusinessDatabaseException $e) {
                    $errors[] = [$role, $p->value, $e->reason->name, $e->diagnostics()];
                }
            }
            app(StaffVerifier::class)->inspect($ref, function ($proof, B\BusinessSession $session) use ($negative, $role, &$evidence) {
                // Independent server denial controls use NULL inputs only.
                $pdo = (new \ReflectionProperty($session, 'pdo'))->getValue($session);
                foreach ($negative as $p) {
                    $n = count($p->contract()['inputs']);
                    try {
                        $stmt = $pdo->prepare('CALL '.$p->value.'('.implode(',', array_fill(0, $n, '?')).')');
                        $stmt->execute(array_fill(0, $n, null));
                        self::fail('Unexpected execute privilege.');
                    } catch (\PDOException $e) {
                        $this->assertSame(1370, $e->errorInfo[1]);
                        $evidence[$role][$p->value] = ['gate' => 'denied', 'mysql' => 1370];
                    }
                }
            });
        }
        file_put_contents(self::HOME.'reports026.json', json_encode($evidence, JSON_THROW_ON_ERROR));
        $this->assertSame([], $errors);
        $this->assertSame(99, $denials);
        $this->assertSame(22, $reports);
    }

    public function test_previous_empty_views(): void
    {
        $this->login(Ref::Admin);
        foreach ([View::CategoryStatistics, View::MembershipExpiration, View::OverdueLoans] as $view) {
            $result = ViewQuery::page($view);
            $this->assertNotEmpty($result->rows);
            json_encode($result, JSON_THROW_ON_ERROR);
        }
    }

    public function test_report_and_payment_faults_dispose_without_retry(): void
    {
        $this->login(Ref::Admin);
        foreach ([2013, 1205, 1213, 0] as $number) {
            $guard = new class extends B\DatabaseEnvironmentGuard
            {
                public int $fault;

                public int $count = 0;

                public \WeakReference $handle;

                public function verify(\PDO $pdo, B\BusinessConnectionIdentity $identity, int $limit): int
                {
                    $id = parent::verify($pdo, $identity, $limit);
                    $this->handle = \WeakReference::create($pdo);
                    $pdo->setAttribute(\PDO::ATTR_STATEMENT_CLASS, [ProcedureFault::class, [$this]]);

                    return $id;
                }
            };
            $guard->fault = $number;
            app()->instance(B\DatabaseEnvironmentGuard::class, $guard);
            try {
                if ($number === 0) {
                    ReportQuery::fetch(P::ReportLibrarySnapshot, $this->inputs(P::ReportLibrarySnapshot));
                } else {
                    BusinessCommand::run(P::RecordPayment, ['fine_id' => '18446744073709551615'] + $this->inputs(P::RecordPayment));
                }
                self::fail();
            } catch (B\BusinessDatabaseException $e) {
                $this->assertSame(match ($number) {
                    1205 => B\Failure::Timeout,1213 => B\Failure::Deadlock,default => B\Failure::UnknownOutcome,
                }, $e->reason);
                $this->assertSame(in_array($number, [1205, 1213], true), $e->confirmedRollback());
                $this->assertNull($e->getPrevious());
            }
            $this->assertSame(1, $guard->count);
            $this->assertNull($guard->handle->get());
        }
    }

    public function test_branch_finance_after_rehearsal(): void
    {
        $this->login(Ref::Finance);
        $p = P::ReportFinancialSummary;
        $report = ReportQuery::fetch($p, ['branch_id' => '1'] + $this->inputs($p));
        $this->assertSame('30.00', $report->rows[0]['assessed']);
        $this->assertSame('18.50', $report->rows[0]['collected']);
        $this->assertSame('11.50', $report->rows[0]['outstanding']);
    }
}

final class ProcedureFault extends \PDOStatement
{
    protected function __construct(private object $guard) {}

    public function execute(?array $params = null): bool
    {
        if (str_starts_with($this->queryString, 'CALL sp_record_payment(')) {
            $this->guard->count++;
            $e = new \PDOException('Injected pre-dispatch fault');
            $e->errorInfo = [$this->guard->fault === 1213 ? '40001' : 'HY000', $this->guard->fault];
            throw $e;
        }

        return parent::execute($params);
    }

    public function fetch(int $mode = \PDO::FETCH_DEFAULT, int $orientation = \PDO::FETCH_ORI_NEXT, int $offset = 0): mixed
    {
        if (str_starts_with($this->queryString, 'CALL sp_report_library_snapshot(')) {
            $this->guard->count++;
            $e = new \PDOException('Injected result interruption');
            $e->errorInfo = ['HY000', 2013];
            throw $e;
        }

        return parent::fetch($mode, $orientation, $offset);
    }
}
