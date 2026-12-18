<?php

namespace Tests\Integration;

use App\Infrastructure\BusinessDatabase as B;
use Illuminate\Support\Facades\Log;
use PDO;
use Pdo\Mysql;
use PDOException;
use Tests\TestCase;
use WeakReference;

final class BusinessConnectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('LIBRARY_DB_TEST_OPT_IN') !== 'phase023') {
            $this->markTestSkipped('Requires explicit isolated integration opt-in.');
        }
        app(B\BusinessDatabaseConfig::class)->validate();
        $this->assertSame('sqlite', config('database.default'));
    }

    private function manager(?B\BusinessCredentialProvider $provider = null, ?B\DatabaseEnvironmentGuard $guard = null): B\BusinessConnectionManager
    {
        return new B\BusinessConnectionManager(app(B\BusinessDatabaseConfig::class), $provider ?? new B\LocalCredentialProvider, $guard ?? new B\DatabaseEnvironmentGuard);
    }

    /** White-box access only inside the opt-in test suite. */
    private function handle(B\BusinessSession $session): PDO
    {
        return (new \ReflectionProperty($session, 'pdo'))->getValue($session);
    }

    private function rejects(B\Failure $expected, callable $operation): void
    {
        try {
            $operation();
            self::fail('Expected rejection');
        } catch (B\BusinessDatabaseException $e) {
            $this->assertSame($expected, $e->reason);
            $this->assertNull($e->getPrevious());
            $this->assertStringNotContainsString('test-marker', (string) $e);
        }
    }

    public function test_live_verified_session_and_overlapping_identities(): void
    {
        request()->merge(['username' => 'root', 'password' => 'test-marker', 'host' => 'other']);
        $manager = app(B\BusinessConnectionManager::class);
        $id = $manager->within(function (B\BusinessSession $a) {
            $row = $a->probe();
            $this->assertSame('lc023_reader@localhost', $row[1]);
            $this->assertSame(['1', '+00:00', 'utf8mb4_0900_ai_ci', 'REPEATABLE-READ', (string) config('business.query_timeout_ms')], array_map('strval', array_slice($row, 2)));
            $pdo = $this->handle($a);
            $this->assertFalse((bool) $pdo->getAttribute(PDO::ATTR_PERSISTENT));
            $this->assertFalse((bool) $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES));
            $this->assertGreaterThan(0, $pdo->query('SELECT COUNT(*) FROM v_library_catalog')->fetchColumn());
            $this->manager(new B\LocalCredentialProvider(B\BusinessConnectionIdentity::Auditor))->within(function ($b) use ($row) {
                $this->assertNotSame($row[0], $b->probe()[0]);
                $this->assertSame('lc023_audit@localhost', $b->probe()[1]);
                $this->assertGreaterThan(0, $this->handle($b)->query('SELECT COUNT(*) FROM v_audit_inspection')->fetchColumn());
            });
            $this->assertSame($row, $a->probe());

            return $row[0];
        });
        $this->assertNotSame($id, $manager->within(fn ($s) => $s->probe()[0]));
        $this->assertSame('sqlite', config('database.default'));
    }

    public function test_live_access_restrictions(): void
    {
        foreach (['v_audit_inspection', 'members'] as $object) {
            $this->rejects(B\Failure::Denied, fn () => $this->manager()->within(fn ($s) => $this->handle($s)->query("SELECT 1 FROM $object LIMIT 1")));
        }
    }

    public function test_live_mismatch_disposes_before_callback(): void
    {
        $guard = new class extends B\DatabaseEnvironmentGuard
        {
            public WeakReference $ref;

            public function verify(PDO $pdo, B\BusinessConnectionIdentity $identity, int $limit): int
            {
                $this->ref = WeakReference::create($pdo);

                return parent::verify($pdo, B\BusinessConnectionIdentity::Auditor, $limit);
            }
        };
        $this->rejects(B\Failure::Fingerprint, fn () => $this->manager(null, $guard)->within(fn () => self::fail()));
        $this->assertNull($guard->ref->get());
    }

    public function test_live_exception_cleanup_and_uncertain_outcome_no_retry(): void
    {
        $calls = 0;
        $scope = null;
        $this->rejects(B\Failure::UnknownOutcome, function () use (&$calls, &$scope) {
            $this->manager()->within(function ($s) use (&$calls, &$scope) {
                $calls++;
                $scope = $s;
                $e = new PDOException('test-marker');
                $e->errorInfo = ['HY000', 2013];
                throw $e;
            });
        });
        $this->assertSame(1, $calls);
        $this->rejects(B\Failure::Unavailable, fn () => $scope->probe());
    }

    public function test_provider_failure_blocks_dispatch(): void
    {
        $provider = $this->createMock(B\BusinessCredentialProvider::class);
        $provider->expects(self::once())->method('identity')->willReturn(B\BusinessConnectionIdentity::Reader);
        $provider->expects(self::once())->method('password')->willThrowException(new B\BusinessDatabaseException(B\Failure::Credentials, credentialStage: 'timeout'));
        $this->rejects(B\Failure::Credentials, fn () => $this->manager($provider)->within(fn () => self::fail()));
    }

    public function test_missing_and_live_invalid_credentials(): void
    {
        $provider = new class implements B\BusinessCredentialProvider
        {
            public string $value = '';

            public function identity(): B\BusinessConnectionIdentity
            {
                return B\BusinessConnectionIdentity::Reader;
            }

            public function password(): string
            {
                return $this->value;
            }
        };
        $this->rejects(B\Failure::Credentials, fn () => $this->manager($provider)->within(fn () => self::fail()));
        Log::spy();
        $provider->value = 'test-marker';
        $this->rejects(B\Failure::Authentication, fn () => $this->manager($provider)->within(fn () => self::fail()));
        foreach (['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug', 'log'] as $method) {
            Log::shouldNotHaveReceived($method);
        }
    }

    public function test_live_driver_rejects_wrong_ca_and_wrong_peer_name(): void
    {
        $this->assertSame('127.0.0.1', gethostbyname('localhost'));
        $bundle = 'C:/Program Files/Git/mingw64/etc/ssl/cert.pem';
        $this->assertFileExists($bundle);
        foreach ([['127.0.0.1', $bundle], ['localhost', B\BusinessDatabaseConfig::TARGET['ca']]] as [$host,$ca]) {
            try {
                // Negative handshakes only. Never send a valid secret or execute SQL.
                @new PDO("mysql:host=$host;port=3307;dbname=library_db;charset=utf8mb4", 'lc023_reader', 'test-marker', [
                    Mysql::ATTR_SSL_VERIFY_SERVER_CERT => true, Mysql::ATTR_SSL_CA => $ca,
                    PDO::ATTR_TIMEOUT => 4, PDO::ATTR_PERSISTENT => false, PDO::ATTR_EMULATE_PREPARES => false,
                    Mysql::ATTR_MULTI_STATEMENTS => false,
                ]);
                self::fail('Unexpected connection');
            } catch (PDOException $e) {
                $this->assertSame(B\Failure::Tls, B\BusinessDatabaseException::translate($e)->reason);
            }
        }
    }

    public function test_open_transaction_discards_session_and_prohibits_reuse(): void
    {
        $ref = null;
        $this->rejects(B\Failure::Fingerprint, function () use (&$ref) {
            $this->manager()->within(function ($s) use (&$ref) {
                $pdo = $this->handle($s);
                $ref = WeakReference::create($pdo);
                $pdo->exec('START TRANSACTION READ ONLY');
                $s->probe();
            });
        });
        $this->assertNull($ref->get());
    }

    public function test_multi_statement_support_is_disabled(): void
    {
        try {
            $this->manager()->within(fn ($s) => $this->handle($s)->query('SELECT 1; SELECT 2'));
            self::fail('Multi statement request unexpectedly accepted');
        } catch (B\BusinessDatabaseException $e) {
            $this->assertSame(['42000', 1064], $e->diagnostics());
        }
    }

    public function test_health_output_contains_no_identifiers_or_driver_diagnostics(): void
    {
        $result = app(B\BusinessDatabaseHealthCheck::class)->report();
        $this->assertTrue($result['available'] && $result['fingerprint_verified'] && $result['tls_verified']);
        $this->assertSame(['environment', 'enabled', 'available', 'tls_verified', 'fingerprint_verified', 'latency_ms', 'failure'], array_keys($result));
        $this->assertNull($result['failure']);
    }
}
