<?php

namespace Tests\Integration;

use App\Business\CommandContext;
use App\Business\Criteria;
use App\Business\View;
use App\Business\ViewQuery;
use App\BusinessIdentity\CredentialReference as Ref;
use App\Infrastructure\BusinessDatabase as B;
use App\Models\StaffBinding;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('LIBRARY_DB_TEST_OPT_IN') !== 'phase023') {
            $this->markTestSkipped('Explicit isolated integration only.');
        }
        app(B\BusinessDatabaseConfig::class)->validate();
        $this->assertSame(':memory:', app('db')->connection()->getDatabaseName());
    }

    private function login(Ref $ref): void
    {
        $user = User::factory()->create();
        StaffBinding::forceCreate(['user_id' => $user->id, 'credential_ref' => $ref->value, 'staff_id' => $ref->expectedStaffId(), 'expected_role' => $ref->identity()->role(), 'status' => 'active']);
        $this->actingAs($user);
    }

    public function test_authorized_evidence_for_lost_responses(): void
    {
        $this->login(Ref::Audit);
        foreach (['lostPayment' => ['22', 'payment.recorded'], 'lost' => ['20', 'loan.issued'], 'malformed' => ['20', 'loan.issued']] as $name => [$actor,$action]) {
            $page = CommandContext::auditFor('LC027-'.$name, $actor);
            $this->assertCount(1, $page->rows);
            $this->assertSame($action, $page->rows[0]->fields['action']);
            $this->assertSame($actor, $page->rows[0]->fields['actor_user_id']);
            $this->assertArrayNotHasKey('target_key', $page->rows[0]->fields);
            $this->assertArrayNotHasKey('correlation_id', $page->rows[0]->fields);
        }
        $this->assertSame([], CommandContext::auditFor('LC027-lostPayment', '20')->rows);
        $this->assertSame([], CommandContext::auditFor('LC027-during', '21')->rows);
        $this->login(Ref::Librarian);
        foreach (['54', '55'] as $copy) {
            $this->assertCount(1, ViewQuery::page(View::ActiveLoans, new Criteria(['copy_id' => $copy]))->rows);
        }
    }

    public function test_finance_can_observe_balance_but_not_audit(): void
    {
        $this->login(Ref::Finance);
        $row = ViewQuery::page(View::OutstandingFines, new Criteria(['fine_id' => '8']))->rows[0]->fields;
        $this->assertSame('4.25', $row['balance']);
        $this->assertSame('1.75', $row['collected']);
        $this->expectException(AuthorizationException::class);
        CommandContext::auditFor('LC027-lostPayment', '22');
    }

    public function test_provider_cleanup_and_safe_diagnostics(): void
    {
        $provider = new B\LocalCredentialProvider;
        $provider->password();
        $sample = $provider->diagnostics();
        $this->assertTrue($sample['closed']);
        $this->assertTrue($sample['validated']);
        $this->assertFalse($sample['timeout']);
        $this->assertSame(0, $sample['exit']);
        $this->assertSame('ok', $sample['stage']);
        $this->assertSame([], array_diff(array_keys($sample), ['closed', 'stage', 'spawn_ms', 'child_ms', 'file_ms', 'decrypt_ms', 'startup_ms', 'pipe_ms', 'parse_ms', 'cleanup_ms', 'validated', 'timeout', 'exit', 'total_ms']));
    }

    public function test_rejected_guard_does_not_retain_connection_in_exception(): void
    {
        $guard = new class extends B\DatabaseEnvironmentGuard
        {
            public \WeakReference $handle;

            public function verify(\PDO $pdo, B\BusinessConnectionIdentity $identity, int $limit): int
            {
                parent::verify($pdo, $identity, $limit);
                $this->handle = \WeakReference::create($pdo);
                throw new B\BusinessDatabaseException(B\Failure::Unavailable);
            }
        };
        $manager = new B\BusinessConnectionManager(app(B\BusinessDatabaseConfig::class), new B\LocalCredentialProvider, $guard);
        try {
            $manager->within(fn () => self::fail());
            self::fail();
        } catch (B\BusinessDatabaseException $e) {
            $this->assertNull($e->getPrevious());
            $this->assertNull($guard->handle->get());
        }
    }
}
