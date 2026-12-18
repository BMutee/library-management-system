<?php

namespace App\Business;

use JsonSerializable;
use UnexpectedValueException;

final readonly class ProcedureResult implements JsonSerializable
{
    /** @param list<array<string,string|bool|null>> $rows */
    private function __construct(public Procedure $procedure, public array $rows, public array $milliseconds, public ?CommandContext $context = null) {}

    public function committed(CommandContext $context): self
    {
        return new self($this->procedure, $this->rows, $this->milliseconds, $context);
    }

    public function outcome(): ?CommandOutcome
    {
        return $this->context ? CommandOutcome::Committed : null;
    }

    public static function map(Procedure $procedure, #[\SensitiveParameter] array $sets, array $timing = []): self
    {
        $start = hrtime(true);
        if (array_keys($sets) !== [0] || ! is_array($sets[0]) || ! array_is_list($sets[0])
            || ((! $procedure->report() || $procedure === Procedure::ReportLibrarySnapshot) && count($sets[0]) !== 1)) {
            self::invalid();
        }
        $fields = $procedure->contract()['fields'];
        $rows = [];
        foreach ($sets[0] as $row) {
            if (! is_array($row) || array_keys($row) !== array_keys($fields)) {
                self::invalid();
            }
            foreach ($fields as $key => $type) {
                $v = $row[$key];
                if ($v === null && str_ends_with($type, '?')) {
                    continue;
                }
                if ($key === 'details') {
                    if (! is_string($v) || ! json_validate($v)) {
                        self::invalid();
                    }

                    continue;
                }
                if ($key === 'status' && ! in_array($v, $procedure === Procedure::CreateReservation ? ['ready', 'waiting'] : ['expired', 'cancelled'], true)) {
                    self::invalid();
                }
                if ($type === 'bool') {
                    $row[$key] = match ($v) {
                        0,'0' => false,1,'1' => true,default => self::invalid(),
                    };

                    continue;
                }
                $row[$key] = ViewRow::scalar(match ($key) {
                    'status' => 'reservation_status',default => $key
                }, $type, $v);
            }
            unset($row['details'],$row['target_key'],$row['correlation_id'],$row['error_summary']);
            $rows[] = $row;
        }
        $timing['mapping'] = (hrtime(true) - $start) / 1e6;

        return new self($procedure, $rows, $timing);
    }

    private static function invalid(): never
    {
        throw new UnexpectedValueException('Invalid procedure result.');
    }

    public function jsonSerialize(): array
    {
        return $this->rows;
    }
}
