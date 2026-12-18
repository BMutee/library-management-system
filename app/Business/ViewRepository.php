<?php

namespace App\Business;

use InvalidArgumentException;
use UnexpectedValueException;

/** Fixed projection and a positional binding list. No caller-supplied SQL. */
final readonly class ViewRepository
{
    public string $sql;

    public array $bindings;

    public function __construct(View $view, Criteria $criteria)
    {
        $spec = $view->contract();
        $fields = $spec['fields'];
        $where = $values = [];
        foreach ($criteria->filters as $field => $value) {
            if ($view === View::AuditInspection && $field === 'correlation_id' && is_string($value)) {
                $where[] = 'CAST(correlation_id AS BINARY) = CAST(? AS BINARY)';
                $values[] = CommandContext::reference($value);

                continue;
            }
            if ($value === null && isset($fields[$field]) && str_ends_with($fields[$field], '?')) {
                $where[] = "$field IS NULL";

                continue;
            }
            self::allowed($field, $spec['filters']);
            try {
                if (ViewRow::flag($field) ? ! is_bool($value) : (! is_string($value) || trim($value) === '' || mb_strlen($value) > 100)) {
                    throw new InvalidArgumentException('Invalid filter.');
                }
                $values[] = is_bool($value) ? (int) $value : ViewRow::scalar($field, $fields[$field], $value);
            } catch (UnexpectedValueException) {
                throw new InvalidArgumentException('Invalid filter.');
            }
            $where[] = "$field = ?";
        }
        if (($field = $criteria->searchField) !== null) {
            self::allowed($field, $spec['search']);
            $pattern = '%'.strtr($criteria->term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $where[] = in_array($field, ['author_credits', 'categories'], true)
                ? "JSON_SEARCH($field,'one',?,'!') IS NOT NULL"
                : "$field LIKE ? ESCAPE '!'";
            $values[] = $pattern;
        }
        if (($field = $criteria->dateField) !== null) {
            self::allowed($field, $spec['dates']);
            $timestamp = str_starts_with($fields[$field], 'datetime');
            if ($criteria->from !== null) {
                $where[] = "$field >= ?";
                $values[] = $criteria->from.($timestamp ? ' 00:00:00.000000' : '');
            }
            if ($criteria->through !== null) {
                $where[] = "$field <= ?";
                $values[] = $criteria->through.($timestamp ? ' 23:59:59.999999' : '');
            }
        }
        $keys = $spec['key'];
        if (($field = $criteria->sort) !== null) {
            self::allowed($field, $spec['sort']);
            $keys = array_diff($keys, [$field]);
            array_unshift($keys, $field.($criteria->descending ? ' DESC' : ' ASC'));
        }
        $this->sql = 'SELECT '.implode(', ', array_keys($fields)).' FROM '.$view->value
            .($where ? ' WHERE '.implode(' AND ', $where) : '')
            .($keys ? ' ORDER BY '.implode(', ', $keys) : '').' LIMIT ? OFFSET ?';
        $this->bindings = [...$values, $criteria->size + 1, ($criteria->page - 1) * $criteria->size];
    }

    private static function allowed(mixed $field, array $fields): void
    {
        if (! in_array($field, $fields, true)) {
            throw new InvalidArgumentException('Unsupported field.');
        }
    }
}
