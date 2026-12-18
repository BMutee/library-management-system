<?php

namespace App\Infrastructure\BusinessDatabase;

use App\Business\CommandContext;
use App\Business\CommandOutcome;
use PDOException;
use RuntimeException;

final class BusinessDatabaseException extends RuntimeException
{
    public function __construct(public readonly Failure $reason, private readonly ?string $state = null, private readonly ?int $native = null, private readonly bool $rolledBack = false, public readonly ?string $credentialStage = null, public readonly CommandOutcome $outcome = CommandOutcome::BeforeDispatch, public readonly ?CommandContext $context = null)
    {
        parent::__construct('Business database operation could not be completed.');
    }

    public function diagnostics(): array
    {
        return [$this->state, $this->native];
    }

    /** The server has returned an error from a transaction-owning write.
     * Transport and post-commit failures are never safe to classify as rollback.
     */
    public function confirmedRollback(): bool
    {
        return $this->rolledBack;
    }

    public static function procedure(#[\SensitiveParameter] PDOException $error, bool $write, ?CommandContext $context = null): self
    {
        $translated = self::translate($error, true);
        [$state,$native] = $translated->diagnostics();
        $kind = match (true) {
            $state === '45003' => Failure::Identity,
            in_array($state, ['45004', '45021'], true) => Failure::Missing,
            in_array($state, ['45006', '45007', '45008', '45009', '45012', '45013', '45014', '45015', '45017', '45018', '45022', '45026', '45028'], true) => Failure::Conflict,
            $native === 1644 && str_starts_with($state ?? '', '45') && $state !== '45032' => Failure::Validation,
            $write && $translated->reason === Failure::Unexpected => Failure::UnknownOutcome,
            default => $translated->reason
        };
        $rolledBack = $write && (in_array($kind, [Failure::Constraint, Failure::Deadlock, Failure::Timeout], true)
            || ($native === 1644 && ! in_array($state, ['45001', '45002', '45029'], true)
                && in_array($kind, [Failure::Identity, Failure::Validation, Failure::Missing, Failure::Conflict], true)));

        $outcome = match (true) {
            ! $write => CommandOutcome::BeforeDispatch,
            $rolledBack && $native === 1644 => CommandOutcome::Rejected,
            $rolledBack => CommandOutcome::RolledBack,
            $kind === Failure::Denied || in_array($state, ['45001', '45002', '45029'], true) => CommandOutcome::Rejected,
            default => CommandOutcome::Unknown,
        };

        return new self($kind, $state, $native, $rolledBack, outcome: $outcome, context: $context);
    }

    public static function interrupted(CommandContext $context, bool $commitEvidence, ?PDOException $error = null): self
    {
        [$state,$native] = $error ? self::translate($error, true)->diagnostics() : [null, null];

        return new self($commitEvidence ? Failure::ResultUnavailable : Failure::UnknownOutcome, $state, $native,
            outcome: $commitEvidence ? CommandOutcome::ResultFailed : CommandOutcome::Unknown, context: $context);
    }

    public static function translate(#[\SensitiveParameter] PDOException $error, bool $inFlight = false): self
    {
        $n = (int) ($error->errorInfo[1] ?? $error->getCode());
        $s = $error->errorInfo[0] ?? null;
        $reason = match (true) {
            $n === 2026, $n === 2002 && preg_match('/SSL|TLS|certificate/i', $error->getMessage()) === 1 => Failure::Tls,
            in_array($n, [1045, 3118], true) => Failure::Authentication,
            in_array($n, [1044, 1142, 1143, 1227, 1370], true) || in_array($s, ['45003', '45032'], true) => Failure::Denied,
            $s === '23000' || in_array($n, [1062, 1451, 1452, 3819], true) => Failure::Constraint,
            $n === 1205 => Failure::Timeout,
            $n === 1213 => Failure::Deadlock,
            in_array($n, [2002, 2003, 2006, 2013, 2055], true) || str_starts_with($s ?? '', '08') => $inFlight ? Failure::UnknownOutcome : Failure::Unavailable,
            default => Failure::Unexpected,
        };

        return new self($reason, $s, $n);
    }
}
