<?php

namespace Tests\Unit;

use App\Infrastructure\BusinessDatabase as B;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class BusinessDatabaseTest extends TestCase
{
    public function test_framework_only_resolves_sqlite(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(['sqlite'], array_keys(config('database.connections')));
        foreach (['queue.failed.database', 'queue.batching.database', 'queue.connections.database.connection', 'session.connection', 'cache.stores.database.connection'] as $key) {
            $this->assertSame('sqlite', config($key));
        }
    }

    public function test_ordinary_tests_cannot_open_business_connection(): void
    {
        config(['business.enabled' => false]);
        $this->assertFalse(app(B\BusinessDatabaseConfig::class)->enabled());
        $this->expectException(B\BusinessDatabaseException::class);
        app(B\BusinessConnectionManager::class)->within(fn () => self::fail());
    }

    public static function invalid(): array
    {
        return [['enabled', false], ['host', null], ['host', 'production.invalid'], ['port', '3306'], ['database', 'other'],
            ['uuid', 'wrong'], ['version', '8.4.12'], ['environment', 'production'], ['ca', null], ['ca', 'other.pem'],
            ['verify_tls', false], ['connect_timeout', 0], ['query_timeout_ms', -1]];
    }

    #[DataProvider('invalid')]
    public function test_rejects_invalid_settings(string $key, mixed $value): void
    {
        $settings = B\BusinessDatabaseConfig::TARGET + ['enabled' => true, 'connect_timeout' => 4, 'query_timeout_ms' => 3000];
        $settings[$key] = $value;
        $this->expectException(B\BusinessDatabaseException::class);
        (new B\BusinessDatabaseConfig($settings))->validate();
    }

    public static function errors(): array
    {
        return [[1045, '28000', B\Failure::Authentication], [2003, 'HY000', B\Failure::Unavailable],
            [2026, 'HY000', B\Failure::Tls], [1142, '42000', B\Failure::Denied], [1452, '23000', B\Failure::Constraint],
            [1205, 'HY000', B\Failure::Timeout], [1213, '40001', B\Failure::Deadlock],
            [2013, 'HY000', B\Failure::UnknownOutcome], [9999, 'HY000', B\Failure::Unexpected]];
    }

    #[DataProvider('errors')]
    public function test_sanitizes_errors(int $number, string $state, B\Failure $expected): void
    {
        $raw = new PDOException('internal-sensitive-marker');
        $raw->errorInfo = [$state, $number, 'internal-sensitive-marker'];
        $e = B\BusinessDatabaseException::translate($raw, $number === 2013);
        $this->assertSame($expected, $e->reason);
        $this->assertSame([$state, $number], $e->diagnostics());
        $this->assertNull($e->getPrevious());
        $this->assertStringNotContainsString('internal-sensitive-marker', (string) $e);
    }

    public function test_unavailable_provider_is_not_queried_when_disabled(): void
    {
        config(['business.enabled' => false]);
        $this->expectException(B\BusinessDatabaseException::class);
        app(B\BusinessCredentialProvider::class)->password();
    }

    public function test_disabled_health_check_does_not_connect(): void
    {
        config(['business.enabled' => false]);
        $result = app(B\BusinessDatabaseHealthCheck::class)->report();
        $this->assertFalse($result['enabled']);
        $this->assertFalse($result['available']);
        $this->assertFalse($result['tls_verified']);
    }
}
