<?php

namespace App\Infrastructure\BusinessDatabase;

final readonly class CurrentActor
{
    private function __construct(public string $staffId, public string $roleCode) {}

    public static function fromResults(array $sets): self
    {
        $row = $sets[0][0] ?? null;
        $id = $row['staff_id'] ?? null;
        $role = $row['role_code'] ?? null;
        if ($sets !== [[$row]] || ! is_array($row) || array_keys($row) !== ['staff_id', 'role_code']
            || ! is_string($id) || ! preg_match('/^[1-9][0-9]{0,19}$/D', $id)
            || (strlen($id) === 20 && strcmp($id, '18446744073709551615') > 0)
            || ! in_array($role, ['admin', 'circulation', 'catalog', 'finance', 'reporting', 'audit'], true)) {
            throw new BusinessDatabaseException(Failure::Fingerprint);
        }

        return new self($id, $role);
    }
}
