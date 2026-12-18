<?php

namespace App\Infrastructure\BusinessDatabase;

final readonly class BusinessDatabaseHealthCheck
{
    public function __construct(private BusinessDatabaseConfig $config, private BusinessConnectionManager $manager) {}

    public function report(): array
    {
        $start = hrtime(true);
        $category = null;
        $enabled = $this->config->enabled();
        try {
            if ($enabled) {
                $this->manager->within(fn (BusinessSession $s) => $s->probe());
            }
        } catch (BusinessDatabaseException $e) {
            $category = $e->reason->value;
        } catch (\Throwable) {
            $category = Failure::Unexpected->value;
        }
        $ok = $enabled && $category === null;

        return ['environment' => 'integration', 'enabled' => $enabled, 'available' => $ok,
            'tls_verified' => $ok, 'fingerprint_verified' => $ok,
            'latency_ms' => round((hrtime(true) - $start) / 1e6, 2), 'failure' => $category];
    }
}
