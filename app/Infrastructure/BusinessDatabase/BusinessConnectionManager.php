<?php

namespace App\Infrastructure\BusinessDatabase;

use Closure;
use PDO;
use Pdo\Mysql;
use PDOException;

final readonly class BusinessConnectionManager
{
    public function __construct(private BusinessDatabaseConfig $config, private BusinessCredentialProvider $provider, private DatabaseEnvironmentGuard $guard) {}

    public function within(#[\SensitiveParameter] Closure $operation): mixed
    {
        $this->config->validate();
        $identity = $this->provider->identity();
        $session = null;
        $pdo = null;
        try {
            $start = hrtime(true);
            $password = $this->provider->password();
            $credentials = hrtime(true);
            try {
                $pdo = $this->connect($identity, $password);
            } finally {
                unset($password);
            }
            $connected = hrtime(true);
            $id = $this->guard->verify($pdo, $identity, $this->config->timeout(true));
            $session = new BusinessSession($pdo, $id, [
                'credentials' => ($credentials - $start) / 1e6,
                'connection_tls' => ($connected - $credentials) / 1e6,
                'tls_probe' => $this->guard->tlsMilliseconds(),
                'environment' => (hrtime(true) - $connected) / 1e6 - $this->guard->tlsMilliseconds(),
            ]);

            return $operation($session);
        } catch (BusinessDatabaseException $e) {
            // A guard failure trace can retain verify()'s live PDO argument.
            // Rebuild only sanitized fields at the scope boundary, without chaining.
            [$state,$native] = $e->diagnostics();
            throw new BusinessDatabaseException($e->reason, $state, $native, $e->confirmedRollback(), $e->credentialStage, $e->outcome, $e->context);
        } catch (PDOException $e) {
            $failure = BusinessDatabaseException::translate($e, $session !== null);
            [$state,$native] = $failure->diagnostics();
            throw new BusinessDatabaseException($failure->reason, $state, $native);
        } finally {
            $session?->close();
            $pdo = null;
        }
    }

    private function connect(BusinessConnectionIdentity $identity, #[\SensitiveParameter] string $password): PDO
    {
        if ($password === '') {
            throw new BusinessDatabaseException(Failure::Credentials);
        }
        $t = BusinessDatabaseConfig::TARGET;
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $t['host'], $t['port'], $t['database']);

        return @new Mysql($dsn, $identity->value, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => $this->config->timeout(),
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false,
            Mysql::ATTR_MULTI_STATEMENTS => false,
            Mysql::ATTR_LOCAL_INFILE => false,
            Mysql::ATTR_SSL_CA => $t['ca'],
            Mysql::ATTR_SSL_VERIFY_SERVER_CERT => true,
        ]);
    }
}
