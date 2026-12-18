<?php

namespace App\Infrastructure\BusinessDatabase;

final readonly class BusinessDatabaseConfig
{
    public const TARGET = [
        'environment' => 'integration', 'host' => '127.0.0.1', 'port' => '3307', 'database' => 'library_db',
        'uuid' => 'f3e8c4ea-f656-11f1-8841-dc2148648df8', 'version' => '8.4.13',
        'ca' => 'D:/LibraCoreIntegration/tls/ca.pem', 'verify_tls' => true,
    ];

    public function __construct(private array $settings) {}

    public function enabled(): bool
    {
        return ($this->settings['enabled'] ?? false) === true;
    }

    public function validate(): void
    {
        if (! $this->enabled() || PHP_SAPI !== 'cli' || ! app()->environment('local', 'testing')
            || config('database.default') !== 'sqlite') {
            throw new BusinessDatabaseException(Failure::Configuration);
        }
        foreach (self::TARGET as $key => $expected) {
            if (($this->settings[$key] ?? null) !== $expected) {
                throw new BusinessDatabaseException(Failure::Configuration);
            }
        }
        $this->timeout();
        $this->timeout(true);
        if (app()->environment('testing') && getenv('LIBRARY_DB_TEST_OPT_IN') !== 'phase023') {
            throw new BusinessDatabaseException(Failure::Configuration);
        }
        $ca = self::TARGET['ca'];
        if (! is_file($ca) || @hash_file('sha256', $ca) !== 'd66a8cf3a9d2dfcc18c5a3c305172b781a6b91efe369f0da80328dca3c05cbf4') {
            throw new BusinessDatabaseException(Failure::Tls);
        }
    }

    public function timeout(bool $query = false): int
    {
        $value = $this->settings[$query ? 'query_timeout_ms' : 'connect_timeout'] ?? null;
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $query ? 30000 : 15]]);
        if ($number === false) {
            throw new BusinessDatabaseException(Failure::Configuration);
        }

        return $number;
    }
}
