<?php

namespace Tests\Integration;

use App\BusinessIdentity\CredentialReference;
use App\BusinessIdentity\StaffVerifier;
use App\Infrastructure\BusinessDatabase as B;
use App\Models\StaffBinding;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PDO;
use Tests\TestCase;
use WeakReference;

final class StaffIdentityTest extends TestCase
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

    public function test_effective_grants_and_exact_proof(): void
    {
        foreach ([CredentialReference::Reader, CredentialReference::Audit] as $ref) {
            $evidence = app(StaffVerifier::class)->inspect($ref);
            $this->assertTrue($evidence->grantsMatch);
            $this->assertSame($ref->expectedStaffId(), $evidence->staffId);
            $this->assertSame($ref === CredentialReference::Reader ? 'reporting' : 'audit', $evidence->roleCode);
        }
    }

    public function test_separate_users_authorized_and_connections_are_disposed(): void
    {
        $guard = new class extends B\DatabaseEnvironmentGuard
        {
            public array $scopes = [];

            public function verify(PDO $pdo, B\BusinessConnectionIdentity $identity, int $limit): int
            {
                $id = parent::verify($pdo, $identity, $limit);
                $this->scopes[] = [$id, $identity, WeakReference::create($pdo)];

                return $id;
            }
        };
        app()->instance(B\DatabaseEnvironmentGuard::class, $guard);
        foreach ([CredentialReference::Reader, CredentialReference::Audit] as $index => $ref) {
            $user = User::factory()->create();
            StaffBinding::forceCreate(['user_id' => $user->id, 'credential_ref' => $ref->value, 'staff_id' => $ref->expectedStaffId(),
                'expected_role' => $ref->identity()->role(), 'status' => 'active']);
            $this->actingAs($user);
            $ability = $index === 0 ? 'view.library_catalog' : 'view.audit_inspection';
            $this->assertTrue(Gate::allows('business', [$ability]));
            $this->assertSame($ref->identity(), $guard->scopes[$index][1]);
            $this->assertNull($guard->scopes[$index][2]->get());
        }
        $this->assertNotSame($guard->scopes[0][0], $guard->scopes[1][0]);
    }

    public function test_overlapping_scopes_keep_their_logins(): void
    {
        app(B\BusinessConnectionManager::class)->within(function (B\BusinessSession $session) {
            $before = $session->probe();
            $this->assertSame('lc023_reader@localhost', $before[1]);
            $evidence = app(StaffVerifier::class)->inspect(CredentialReference::Audit);
            $this->assertTrue($evidence->grantsMatch);
            $this->assertSame($before, $session->probe());
        });
    }

    public function test_sqlite_revocation_inside_live_scope_blocks_new_connections(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $binding = StaffBinding::forceCreate(['user_id' => $user->id, 'credential_ref' => 'integration-reader',
            'staff_id' => '11', 'expected_role' => 'library_analyst', 'status' => 'active']);
        $guard = new class extends B\DatabaseEnvironmentGuard
        {
            public int $connections = 0;

            public WeakReference $handle;

            public StaffBinding $binding;

            public function verify(PDO $pdo, B\BusinessConnectionIdentity $identity, int $limit): int
            {
                $id = parent::verify($pdo, $identity, $limit);
                $this->connections++;
                $this->handle = WeakReference::create($pdo);
                $this->binding->revoke();

                return $id;
            }
        };
        $guard->binding = $binding;
        app()->instance(B\DatabaseEnvironmentGuard::class, $guard);
        $this->assertFalse(Gate::allows('business', ['view.library_catalog']));
        $this->assertNull($guard->handle->get());
        $this->assertSame('revoked', $binding->fresh()->status);
        $this->assertFalse(Gate::allows('business', ['view.library_catalog']));
        $this->assertSame(1, $guard->connections);
    }

    public function test_mid_verification_faults_fail_closed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        StaffBinding::forceCreate(['user_id' => $user->id, 'credential_ref' => 'integration-reader', 'staff_id' => '11',
            'expected_role' => 'library_analyst', 'status' => 'active']);

        foreach (['changed', 'lost', 'malformed'] as $fault) {
            $guard = new class extends B\DatabaseEnvironmentGuard
            {
                public WeakReference $handle;

                public string $fault;

                public int $reads = 0;

                public function verify(PDO $pdo, B\BusinessConnectionIdentity $identity, int $limit): int
                {
                    $id = parent::verify($pdo, $identity, $limit);
                    $this->handle = WeakReference::create($pdo);
                    $pdo->setAttribute(PDO::ATTR_STATEMENT_CLASS, [ActorFaultStatement::class, [$this]]);

                    return $id;
                }
            };
            $guard->fault = $fault;
            app()->instance(B\DatabaseEnvironmentGuard::class, $guard);
            $this->assertFalse(Gate::allows('business', ['view.library_catalog']));
            $this->assertSame(2, $guard->reads);
            $this->assertNull($guard->handle->get());
        }
    }
}

/** Inject only on the second actor read, after a real first read and grant check. */
final class ActorFaultStatement extends \PDOStatement
{
    protected function __construct(private object $control) {}

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        $rows = parent::fetchAll($mode, ...$args);
        if (str_starts_with($this->queryString, 'CALL sp_get_current_staff_identity') && ++$this->control->reads === 2) {
            if ($this->control->fault === 'lost') {
                $e = new \PDOException('Simulated connection loss');
                $e->errorInfo = ['HY000', 2013];
                throw $e;
            }
            if ($this->control->fault === 'malformed') {
                return [];
            }
            $rows[0]['staff_id'] = '15';
        }

        return $rows;
    }
}
