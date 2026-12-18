<?php

namespace App\Infrastructure\BusinessDatabase;

use PDO;

class DatabaseEnvironmentGuard
{
    private float $tlsMilliseconds = 0;

    public function tlsMilliseconds(): float
    {
        return $this->tlsMilliseconds;
    }

    public function verify(PDO $pdo, BusinessConnectionIdentity $identity, int $limit): int
    {
        $start = hrtime(true);
        $tls = $pdo->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetchColumn(1);
        if (! is_string($tls) || $tls === '') {
            throw new BusinessDatabaseException(Failure::Tls);
        }
        $this->tlsMilliseconds = (hrtime(true) - $start) / 1e6;
        // mysqlnd negotiates utf8mb4_general_ci even on this 8.4 server.
        $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci');
        $row = $pdo->query('SELECT @@server_uuid, @@port, @@datadir, @@version, DATABASE(), CURRENT_USER(), USER(), CURRENT_ROLE(),
            @@bind_address, @@event_scheduler, @@require_secure_transport, @@global.time_zone, @@session.time_zone,
            @@autocommit, @@character_set_connection, @@collation_connection, @@transaction_isolation,
            @@foreign_key_checks, @@unique_checks, CONNECTION_ID()')->fetch(PDO::FETCH_NUM);
        $t = BusinessDatabaseConfig::TARGET;
        $account = $identity->value.'@localhost';
        $expected = [$t['uuid'], $t['port'], 'D:\\LibraCoreIntegration\\data\\', $t['version'], $t['database'], $account, $account,
            sprintf('`%s`@`%%`', $identity->role()),
            $t['host'], 'DISABLED', '1', '+00:00', '+00:00', '1', 'utf8mb4', 'utf8mb4_0900_ai_ci', 'REPEATABLE-READ', '1', '1'];
        if (! $row || $pdo->inTransaction() || array_map('strval', array_slice($row, 0, -1)) !== $expected) {
            throw new BusinessDatabaseException(Failure::Fingerprint);
        }
        $pdo->exec('SET SESSION max_execution_time = '.$limit);
        if ((int) $pdo->query('SELECT @@max_execution_time')->fetchColumn() !== $limit) {
            throw new BusinessDatabaseException(Failure::Fingerprint);
        }

        return (int) end($row);
    }
}
