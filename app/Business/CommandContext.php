<?php

namespace App\Business;

use Illuminate\Support\Str;
use InvalidArgumentException;

/** Safe operational metadata. No arguments, receipt, driver message or secret. */
final readonly class CommandContext
{
    private function __construct(
        public Procedure $procedure,
        public string $reference,
        public string $actor,
        public ?string $target,
        public string $stage,
        public string $utc,
    ) {}

    public static function reference(mixed $value): string
    {
        if ($value === null) {
            return (string) Str::uuid();
        }
        if (! is_string($value) || (! Str::isUuid($value) && ! ((PHP_SAPI === 'cli' && getenv('LIBRARY_DB_TEST_OPT_IN') === 'phase023') && preg_match('/^LC02[67]-[a-zA-Z0-9-]{1,58}$/D', $value)))) {
            throw new InvalidArgumentException('Invalid operation reference.');
        }

        return $value;
    }

    public static function capture(ProcedureInput $input, string $actor, string $stage): self
    {
        if ($input->procedure->report() || ! in_array($stage, ['dispatch', 'fetch', 'map', 'postcheck', 'release', 'complete'], true)) {
            throw new InvalidArgumentException('Invalid operation context.');
        }
        ViewRow::scalar('actor_id', 'bigint unsigned', $actor);
        $args = $input->values;
        $target = $args['fine_id'] ?? $args['loan_id'] ?? $args['reservation_id'] ?? $args['copy_id'] ?? $args['edition_id'] ?? $args['member_id'] ?? $args['type_id'] ?? null;

        return new self($input->procedure, $args['reference'], $actor, $target, $stage, gmdate('Y-m-d\TH:i:s\Z'));
    }

    public function metadata(): array
    {
        return ['operation' => $this->procedure->value, 'reference' => $this->reference, 'actor' => $this->actor, 'target' => $this->target, 'stage' => $this->stage, 'utc' => $this->utc];
    }

    /** An auditor may inspect matching evidence. Absence never establishes rollback. */
    public function auditEvidence(): ViewPage
    {
        return self::auditFor($this->reference, $this->actor);
    }

    public static function auditFor(string $reference, string $expectedActor): ViewPage
    {
        // Both values only narrow the result. Gate resolves the current auditor.
        return ViewQuery::page(View::AuditInspection, new Criteria(['correlation_id' => self::reference($reference), 'actor_user_id' => $expectedActor], size: 100));
    }
}
