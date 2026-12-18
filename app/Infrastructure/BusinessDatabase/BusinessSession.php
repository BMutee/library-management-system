<?php

namespace App\Infrastructure\BusinessDatabase;

use App\Business\CommandContext;
use App\Business\ProcedureGateway;
use App\Business\ProcedureResult;
use App\Business\ViewPage;
use App\Business\ViewQuery;
use App\Business\ViewRow;
use App\BusinessIdentity\StaffEvidence;
use PDO;
use Pdo\Mysql;
use PDOException;
use Throwable;

/** @internal No connection handles, statements or arbitrary SQL leave this scope. */
final class BusinessSession
{
    public function __construct(private ?PDO $pdo, private readonly int $verifiedId, private readonly array $timings = [])
    {
        $this->verifiedAt = hrtime(true);
    }

    private readonly int $verifiedAt;

    private function __clone() {}

    public function close(): void
    {
        $this->pdo = null;
    }

    public function call(ProcedureGateway $request, StaffEvidence $proof): ProcedureResult
    {
        $input = $request->consume($this);
        $procedure = $input->procedure;
        $state = $this->probe();
        if ((string) $state[2] !== '1' || $state[3] !== '+00:00' || $state[5] !== 'REPEATABLE-READ'
            || $state[1] !== $proof->reference->identity()->value.'@localhost' || ! $proof->staffId) {
            throw new BusinessDatabaseException(Failure::Fingerprint);
        }
        $args = $input->bindings($proof->staffId);
        $start = hrtime(true);
        $timing = $this->timings + ['verification' => ($start - $this->verifiedAt) / 1e6];
        $statement = $this->pdo->prepare('CALL '.$procedure->value.'('.implode(',', array_fill(0, count($args), '?')).')');
        $executed = false;
        $commitEvidence = false;
        $stage = 'dispatch';
        try {
            try {
                $statement->execute($args);
                $executed = true;
                // Every reviewed write emits its sole SELECT after COMMIT.
                $stage = 'fetch';
                $commitEvidence = ! $procedure->report() && $statement->columnCount() > 0;
                $sets = [];
                do {
                    if ($statement->columnCount() === 0) {
                        continue;
                    }
                    $names = [];
                    for ($i = 0; $i < $statement->columnCount(); $i++) {
                        $names[] = $statement->getColumnMeta($i)['name'];
                    }
                    if ($sets || $names !== array_keys($procedure->contract()['fields'])) {
                        throw new BusinessDatabaseException(Failure::Unexpected);
                    }
                    $rows = [];
                    $cap = $input->values['limit'] ?? ($procedure->report() ? 1000 : 1);
                    while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
                        if (count($rows) >= $cap) {
                            throw new BusinessDatabaseException(Failure::Unexpected);
                        }
                        $rows[] = $row;
                    }
                    $sets[] = $rows;
                } while ($statement->nextRowset());
            } finally {
                $statement->closeCursor();
            }
            $stage = 'postcheck';
            $timing['call_fetch'] = (hrtime(true) - $start) / 1e6;
            if (! $this->pdo instanceof Mysql || $this->pdo->getWarningCount() !== 0) {
                throw new BusinessDatabaseException(Failure::Unexpected);
            }
            if ((string) $this->probe()[2] !== '1') {
                throw new BusinessDatabaseException(Failure::Fingerprint);
            }
            $after = $this->currentActor();
            if ($after->staffId !== $proof->staffId || $after->roleCode !== $proof->roleCode) {
                throw new BusinessDatabaseException(Failure::Identity);
            }

            $stage = 'map';
            $result = ProcedureResult::map($procedure, $sets, $timing);

            return $procedure->report() ? $result : $result->committed(CommandContext::capture($input, $proof->staffId, 'complete'));
        } catch (Throwable $e) {
            $this->close();
            $context = $procedure->report() ? null : CommandContext::capture($input, $proof->staffId, $stage);
            if ($e instanceof PDOException && ! $executed) {
                throw BusinessDatabaseException::procedure($e, ! $procedure->report(), $context);
            }
            if (! $procedure->report()) {
                throw BusinessDatabaseException::interrupted($context, $commitEvidence, $e instanceof PDOException ? $e : null);
            }
            if ($e instanceof PDOException) {
                throw BusinessDatabaseException::procedure($e, false);
            }
            throw $e instanceof BusinessDatabaseException ? $e : new BusinessDatabaseException(Failure::Unexpected);
        }
    }

    public function read(ViewQuery $query): ViewPage
    {
        $plan = $query->consume($this);
        $this->probe();
        $start = hrtime(true);
        $statement = $this->pdo->prepare($plan->sql);
        try {
            foreach ($plan->bindings as $i => $value) {
                $statement->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $statement->execute();
            $rows = [];
            while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
                $rows[] = ViewRow::map($query->view, $row);
            }
        } finally {
            $statement->closeCursor();
        }

        return new ViewPage($rows, $query->criteria, (hrtime(true) - $start) / 1e6);
    }

    public function currentActor(): CurrentActor
    {
        $this->probe();
        $statement = $this->pdo->prepare('CALL sp_get_current_staff_identity()');
        try {
            $statement->execute();
            $sets = [];
            do {
                if ($statement->columnCount() > 0) {
                    if ($statement->columnCount() !== 2) {
                        throw new BusinessDatabaseException(Failure::Fingerprint);
                    }
                    $sets[] = $statement->fetchAll(PDO::FETCH_ASSOC);
                }
            } while ($statement->nextRowset());
        } finally {
            $statement->closeCursor();
        }

        return CurrentActor::fromResults($sets);
    }

    /** @return list<string> */
    public function effectiveGrants(BusinessConnectionIdentity $identity): array
    {
        if ($this->probe()[1] !== $identity->value.'@localhost') {
            throw new BusinessDatabaseException(Failure::Fingerprint);
        }

        // Only a fixed enum role can appear in this non-parameterizable clause.
        $statement = "SHOW GRANTS FOR CURRENT_USER USING '".$identity->role()."'@'%'";

        return $this->pdo->query($statement)->fetchAll(PDO::FETCH_COLUMN);
    }

    public function probe(): array
    {
        $pdo = $this->pdo ?? throw new BusinessDatabaseException(Failure::Unavailable);
        $stmt = $pdo->prepare('SELECT CONNECTION_ID(), CURRENT_USER(), @@autocommit, @@session.time_zone, @@collation_connection, @@transaction_isolation, @@max_execution_time WHERE ? = 1');
        $stmt->execute([1]);
        $row = $stmt->fetch(PDO::FETCH_NUM);
        if (! $row || (int) $row[0] !== $this->verifiedId || $pdo->inTransaction()) {
            $this->close();
            throw new BusinessDatabaseException(Failure::Fingerprint);
        }

        return $row;
    }
}
