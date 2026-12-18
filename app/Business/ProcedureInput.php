<?php

namespace App\Business;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use UnexpectedValueException;

final readonly class ProcedureInput
{
    /** @var array<string,string|int|null> */
    public array $values;

    public function __construct(public Procedure $procedure, #[\SensitiveParameter] array $arguments)
    {
        $schema = $procedure->contract()['inputs'];
        unset($schema['staff_id']);
        if (array_diff_key($arguments, $schema) || array_diff_key($schema, $arguments)) {
            self::invalid();
        }
        $values = [];
        foreach ($schema as $key => $type) {
            $value = $key === 'reference' ? CommandContext::reference($arguments[$key]) : $arguments[$key];
            if ($value === null && str_ends_with($type, '?')) {
                $values[$key] = null;

                continue;
            }
            $values[$key] = self::validate($key, rtrim($type, '?'), $value);
        }
        if (isset($values['valid_until']) && $values['valid_from'] >= $values['valid_until']) {
            self::invalid();
        }
        if (isset($values['start_at'])) {
            $a = $values['start_at'];
            $b = $values['end_at'];
            if ($a >= $b || (isset($values['as_of']) && $b > $values['as_of'])
                || (new DateTimeImmutable($a, new DateTimeZone('UTC')))->modify('+366 days') < new DateTimeImmutable($b, new DateTimeZone('UTC'))) {
                self::invalid();
            }
        }
        $this->values = $values;
    }

    private static function validate(string $key, string $type, #[\SensitiveParameter] mixed $value): string|int
    {
        $bounds = match ($key) {
            'limit' => [1, 500],'offset' => [0, 100000],'year' => [1, 9999],'horizon_days' => [1, 365],
            'max_open_loans','max_renewals' => [0, 4294967295],'expected_version' => [1, 4294967295],
            'loan_days','hold_hours' => [1, 2147483647],default => null
        };
        if ($bounds) {
            return is_int($value) && $value >= $bounds[0] && $value <= $bounds[1] ? $value : self::invalid();
        }
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8') || trim($value) === '' || str_contains($value, "\0")) {
            self::invalid();
        }
        if ($type === 'datetime(6)') {
            $d = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s.u\Z', $value, new DateTimeZone('UTC'));
            if (! $d || $d->format('Y-m-d\TH:i:s.u\Z') !== $value || $value[0] === '0') {
                self::invalid();
            }

            return $d->format('Y-m-d H:i:s.u');
        }
        if (str_starts_with($type, 'decimal')) {
            return preg_match('/^(0|[1-9]\d{0,9})\.\d{2}$/D', $value) && ($key !== 'amount' || $value !== '0.00') ? $value : self::invalid();
        }
        if ($key === 'isbn') {
            if (strlen($value) > 255) {
                self::invalid();
            }
            $value = str_replace([' ', '-'], '', $value);
            if (! preg_match('/^97[89]\d{10}$/D', $value)) {
                self::invalid();
            }
            $sum = 0;
            foreach (str_split($value) as $i => $digit) {
                $sum += (int) $digit * ($i % 2 ? 3 : 1);
            }
            if ($sum % 10) {
                self::invalid();
            }
        }
        if (($key === 'method' && ! in_array($value, ['cash', 'card', 'transfer'], true))
            || ($key === 'new_condition' && ! in_array($value, ['in_service', 'repair', 'lost', 'retired'], true))
            || (in_array($key, ['receipt', 'reference'], true) && trim($value) !== $value)) {
            self::invalid();
        }
        try {
            return ViewRow::scalar($key, $type, $value);
        } catch (UnexpectedValueException) {
            self::invalid();
        }
    }

    private static function invalid(): never
    {
        throw new InvalidArgumentException('Invalid procedure arguments.');
    }

    public function bindings(string $staffId): array
    {
        return $this->procedure->report() ? array_values($this->values) : [$staffId, ...array_values($this->values)];
    }

    public function __serialize(): array
    {
        throw new \LogicException('Transient input.');
    }

    public function __unserialize(array $data): void
    {
        throw new \LogicException('Transient input.');
    }
}
