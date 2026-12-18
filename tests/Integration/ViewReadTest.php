<?php

namespace Tests\Integration;

use App\Business\Criteria;
use App\Business\View;
use App\Business\ViewQuery;
use App\BusinessIdentity\BusinessRole;
use App\BusinessIdentity\CredentialReference as Ref;
use App\BusinessIdentity\StaffVerifier;
use App\Infrastructure\BusinessDatabase as B;
use App\Models\StaffBinding;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ViewReadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('LIBRARY_DB_TEST_OPT_IN') !== 'phase023') {
            $this->markTestSkipped('Explicit local integration opt-in required.');
        }
        app(B\BusinessDatabaseConfig::class)->validate();
        $this->assertSame(':memory:', app('db')->connection()->getDatabaseName());
    }

    private function login(Ref $ref): StaffBinding
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return StaffBinding::forceCreate(['user_id' => $user->id, 'credential_ref' => $ref->value, 'staff_id' => $ref->expectedStaffId(),
            'expected_role' => $ref->identity()->role(), 'status' => 'active']);
    }

    public function test_role_matrix(): void
    {
        $inventory = json_decode(file_get_contents(base_path('../docs/phase-02/inventory.json')), true, flags: JSON_THROW_ON_ERROR);
        $results = $errors = [];
        foreach ([Ref::Audit, Ref::Admin, Ref::Reader, Ref::Catalog, Ref::Finance, Ref::Librarian] as $ref) {
            $this->login($ref);
            $role = $ref->identity()->role();
            foreach (View::cases() as $view) {
                $expected = (bool) array_filter($inventory['grants'][$role], fn ($grant) => str_contains($grant, 'SELECT ON `library_db`.`'.$view->value.'`'));
                $start = hrtime(true);
                $info = [];
                try {
                    $page = ViewQuery::page($view);
                    json_encode($page, JSON_THROW_ON_ERROR);
                    $info = ['rows' => count($page->rows), 'more' => $page->hasMore, 'read_ms' => round($page->readMilliseconds, 3)];
                    $status = 'read';
                } catch (AuthorizationException) {
                    $status = 'denied';
                } catch (B\BusinessDatabaseException $e) {
                    $status = $e->reason->name;
                    $info = ['sql' => $e->diagnostics()];
                } catch (\UnexpectedValueException) {
                    $status = 'mapping';
                }
                $results[$role][$view->value] = ['status' => $status, 'total_ms' => round((hrtime(true) - $start) / 1e6, 3)] + $info;
                if ($status !== ($expected ? 'read' : 'denied')) {
                    $errors[] = $role.' '.$view->value.' '.$status;
                }
            }
            file_put_contents('D:/LibraCoreIntegration/matrix025.json', json_encode($results, JSON_THROW_ON_ERROR));
        }
        $this->assertCount(32, View::cases());
        $this->assertSame([], $errors);
    }

    public function test_denied_projections_at_server_and_plan_visibility(): void
    {
        $count = 0;
        foreach ([Ref::Admin, Ref::Reader, Ref::Audit, Ref::Catalog, Ref::Finance, Ref::Librarian] as $ref) {
            app(StaffVerifier::class)->inspect($ref, function ($proof, B\BusinessSession $session) use ($ref, &$count) {
                // Negative controls only. No data fetched and no handles escape this test.
                $pdo = (new \ReflectionProperty($session, 'pdo'))->getValue($session);
                $role = BusinessRole::from($ref->identity()->role());
                foreach (View::cases() as $view) {
                    if ($view->permission()->allows($role)) {
                        continue;
                    }
                    try {
                        $pdo->prepare('SELECT 1 FROM '.$view->value.' LIMIT 0')->execute();
                        self::fail('Unexpected access.');
                    } catch (\PDOException $e) {
                        $this->assertSame(1142, $e->errorInfo[1]);
                        $count++;
                    }
                }
                if ($ref === Ref::Reader) {
                    try {
                        $plan = $pdo->query('EXPLAIN SELECT book_edition_id FROM v_library_catalog ORDER BY book_edition_id LIMIT 26')->fetchAll();
                        $this->assertNotEmpty($plan);
                        $result = 'visible';
                    } catch (\PDOException $e) {
                        $result = $e->errorInfo[1];
                        $this->assertContains($result, [1142, 1345, 1356]);
                    }
                    file_put_contents('D:/LibraCoreIntegration/explain025.txt', (string) $result);
                }
            });
        }
        $this->assertSame(108, $count);
    }

    public function test_paging_and_filters(): void
    {
        $binding = $this->login(Ref::Admin);
        $query = new Criteria(sort: 'edition_title', size: 2);
        $one = ViewQuery::page(View::LibraryCatalog, $query);
        $this->assertTrue($one->hasMore);
        $this->assertSame($one->jsonSerialize()['rows'][0]->fields, ViewQuery::page(View::LibraryCatalog, $query)->rows[0]->fields);
        $two = ViewQuery::page(View::LibraryCatalog, new Criteria(sort: 'edition_title', page: 2, size: 2));
        $ids = fn ($p) => array_map(fn ($r) => $r->fields['book_edition_id'], $p->rows);
        $this->assertEmpty(array_intersect($ids($one), $ids($two)));
        $row = $one->rows[0]->fields;
        $matches = ViewQuery::page(View::LibraryCatalog, new Criteria(['book_edition_id' => $row['book_edition_id'], 'language_id' => $row['language_id']], 'edition_title', $row['edition_title']));
        $this->assertCount(1, $matches->rows);
        $this->assertSame([], ViewQuery::page(View::LibraryCatalog, new Criteria(['isbn_13' => '0000000000000']))->rows);
        $stock = ViewQuery::page(View::CopyConditionSummary)->rows[0]->fields;
        $filtered = ViewQuery::page(View::CopyConditionSummary, new Criteria(['service_state' => $stock['service_state'], 'branch_id' => $stock['branch_id']]));
        $this->assertSame($stock, $filtered->rows[0]->fields);
        $descending = ViewQuery::page(View::LibraryCatalog, new Criteria(sort: 'book_edition_id', descending: true, size: 2));
        $this->assertGreaterThan($ids($descending)[1], $ids($descending)[0]);
        $this->assertSame([], ViewQuery::page(View::LibraryCatalog, new Criteria(searchField: 'edition_title', term: "%_!' OR 1=1"))->rows);
        $this->assertFalse(ViewQuery::page(View::LibraryCatalog, new Criteria(size: 100))->hasMore);
        $this->assertSame([], ViewQuery::page(View::LibraryCatalog, new Criteria(size: 100, page: 101))->rows);
        $detail = ViewQuery::page(View::BookCatalogDetailed)->rows[0]->fields;
        $this->assertNotEmpty(ViewQuery::page(View::BookCatalogDetailed, new Criteria(searchField: 'author_credits', term: array_values($detail['author_credits'])[0]))->rows);
        $this->assertSame([], ViewQuery::page(View::BookCatalogDetailed, new Criteria(searchField: 'categories', term: '%_'))->rows);
        $money = ViewQuery::page(View::FinancialSummary)->rows[0]->fields['totals'];
        $this->assertMatchesRegularExpression('/^\d+\.\d{2}$/D', $money['received_afn']);
        $month = ViewQuery::page(View::MonthlyFinancialSummary)->rows[0]->fields;
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-01$/D', $month['month_start']);
        $this->assertIsString($month['assessed']);
        $loan = ViewQuery::page(View::MemberCirculation, new Criteria(['returned_at' => null]))->rows[0]->fields;
        $this->assertMatchesRegularExpression('/T\d\d:\d\d:\d\d\.\d{6}Z$/D', $loan['checked_out_at']);
        $day = substr($loan['checked_out_at'], 0, 10);
        $this->assertNotEmpty(ViewQuery::page(View::MemberCirculation, new Criteria(['loan_id' => $loan['loan_id']], dateField: 'checked_out_at', from: $day, through: $day))->rows);
        $binding->forceFill(['staff_id' => '999'])->save();
        $this->expectException(AuthorizationException::class);
        ViewQuery::page(View::LibraryCatalog);
    }

    public function test_failed_select_is_sanitized_and_disposed(): void
    {
        $this->login(Ref::Reader);
        $guard = new class extends B\DatabaseEnvironmentGuard
        {
            public \WeakReference $handle;

            public function verify(\PDO $pdo, B\BusinessConnectionIdentity $identity, int $limit): int
            {
                $id = parent::verify($pdo, $identity, $limit);
                $this->handle = \WeakReference::create($pdo);
                $pdo->setAttribute(\PDO::ATTR_STATEMENT_CLASS, [FailedReadStatement::class, []]);

                return $id;
            }
        };
        app()->instance(B\DatabaseEnvironmentGuard::class, $guard);
        try {
            ViewQuery::page(View::LibraryCatalog);
            self::fail();
        } catch (B\BusinessDatabaseException $e) {
            $this->assertSame(B\Failure::UnknownOutcome, $e->reason);
            $this->assertStringNotContainsString('marker', $e->getMessage());
            $this->assertNull($e->getPrevious());
        }
        $this->assertNull($guard->handle->get());
    }
}

final class FailedReadStatement extends \PDOStatement
{
    protected function __construct() {}

    public function execute(?array $params = null): bool
    {
        $ok = parent::execute($params);
        if (str_contains($this->queryString, ' FROM v_library_catalog ')) {
            $error = new \PDOException('marker');
            $error->errorInfo = ['HY000', 2013];
            throw $error;
        }

        return $ok;
    }
}
