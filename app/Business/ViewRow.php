<?php

namespace App\Business;

use DateTimeImmutable;
use DateTimeZone;
use JsonSerializable;
use UnexpectedValueException;

final readonly class ViewRow implements JsonSerializable
{
    /** @param array<string,string|bool|array|null> $fields */
    private function __construct(public View $view, public array $fields) {}

    public static function map(View $view, #[\SensitiveParameter] array $row): self
    {
        $types = $view->contract()['fields'];
        if (array_keys($types) !== array_keys($row)) {
            self::invalid();
        }
        foreach ($types as $key => $type) {
            $raw = $row[$key];
            if ($raw === null && str_ends_with($type, '?')) {
                continue;
            }
            $row[$key] = str_starts_with($type, 'json')
                ? self::document($key, $raw)
                : self::scalar($key, $type, $raw);
        }

        return new self($view, $row);
    }

    public static function flag(string $key): bool
    {
        return in_array($key, ['is_active', 'is_overdue', 'is_eligible', 'has_waiting_reservations'], true);
    }

    public static function scalar(string $key, string $type, #[\SensitiveParameter] mixed $raw): string|bool
    {
        if (self::flag($key)) {
            return match ($raw) {
                '1',1 => true, '0',0 => false, default => self::invalid()
            };
        }
        if (str_contains($type, 'int')) {
            $max = match (rtrim($type, '?')) {
                'int unsigned' => '4294967295','smallint unsigned' => '65535','bigint' => '9223372036854775807',
                'bigint unsigned' => '18446744073709551615', default => self::invalid()
            };

            return self::unsigned($raw, $max, str_ends_with($key, '_id'));
        }
        if (! is_string($raw) || ! mb_check_encoding($raw, 'UTF-8')) {
            self::invalid();
        }
        if (str_starts_with($type, 'date')) {
            $day = ! str_starts_with($type, 'datetime');
            $fmt = $day ? 'Y-m-d' : 'Y-m-d H:i:s.u';
            if (str_contains($raw, "\0") || ($raw[0] ?? '0') === '0') {
                self::invalid();
            }
            $date = DateTimeImmutable::createFromFormat('!'.$fmt, $raw, new DateTimeZone('UTC'));
            if (! $date || $date->format($fmt) !== $raw) {
                self::invalid();
            }

            return $day ? $raw : $date->format('Y-m-d\TH:i:s.u\Z');
        }
        if (preg_match('/^decimal\((\d+),2\)/', $type, $m)) {
            if (! preg_match('/^-?(0|[1-9]\d*)\.\d{2}$/D', $raw, $parts) || strlen($parts[1]) > $m[1] - 2) {
                self::invalid();
            }

            return $raw;
        }
        if (! preg_match('/^(?:var)?char\((\d+)\)/', $type, $m) || mb_strlen($raw) > $m[1]) {
            self::invalid();
        }
        $ok = match ($key) {
            'service_state' => in_array($raw, ['in_service', 'repair', 'lost', 'retired'], true),
            'status' => in_array($raw, ['running', 'succeeded', 'failed', 'interrupted'], true),
            'isbn_13' => preg_match('/^\d{13}$/D', $raw),
            'run_id' => preg_match('/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/iD', $raw),
            default => true
        };

        return $ok ? $raw : self::invalid();
    }

    private static function unsigned(mixed $raw, string $max = '18446744073709551615', bool $positive = false): string
    {
        if (! is_int($raw) && ! is_string($raw)) {
            self::invalid();
        }
        $s = (string) $raw;
        if (! preg_match('/^(0|[1-9]\d*)$/D', $s) || ($positive && $s === '0') || strlen($s) > strlen($max)
            || (strlen($s) === strlen($max) && strcmp($s, $max) > 0)) {
            self::invalid();
        }

        return $s;
    }

    private static function document(string $key, #[\SensitiveParameter] mixed $raw): array
    {
        if (! is_string($raw)) {
            self::invalid();
        }
        if ($key === 'available_by_branch' && ! preg_match('/^\s*\{\s*(?:"[1-9]\d*"\s*:\s*[1-9]\d*\s*(?:,\s*"[1-9]\d*"\s*:\s*[1-9]\d*\s*)*)?\}\s*$/D', $raw)) {
            self::invalid();
        }
        if ($key === 'totals') {
            // Only a flat object of unquoted nonnegative numbers is valid.
            // Quote the tokens before JSON decoding to avoid binary floats.
            if (preg_match('/"\s*:\s*"/', $raw)) {
                self::invalid();
            }
            $raw = preg_replace('/:\s*((?:0|[1-9]\d*)(?:\.\d{1,2})?)(?=\s*[,}])/', ':"$1"', $raw, -1, $n);
            if ($n !== 4) {
                self::invalid();
            }
        }
        $doc = json_decode($raw, false, 4, JSON_BIGINT_AS_STRING);
        if (! is_object($doc)) {
            self::invalid();
        }
        $data = (array) $doc;
        if ($key === 'totals') {
            $out = ['fine_count' => self::unsigned($data['fine_count'] ?? null)];
            foreach (['assessed_afn', 'received_afn', 'outstanding_afn'] as $k) {
                $value = $data[$k] ?? null;
                if (! is_string($value) || ! preg_match('/^(0|[1-9]\d*)(?:\.(\d{1,2}))?$/D', $value, $parts)) {
                    self::invalid();
                }
                $out[$k] = self::scalar($k, 'decimal(28,2)', $parts[1].'.'.str_pad($parts[2] ?? '', 2, '0'));
            }

            return count($data) === 4 ? $out : self::invalid();
        }
        foreach ($data as $index => $value) {
            self::unsigned($index, positive: true);
            if ($key === 'available_by_branch') {
                $data[$index] = self::unsigned($value);
            } elseif (! is_string($value)) {
                self::invalid();
            }
        }

        return $data;
    }

    private static function invalid(): never
    {
        throw new UnexpectedValueException('Invalid business result.');
    }

    public function jsonSerialize(): array
    {
        return array_map(fn ($value) => is_array($value) ? (object) $value : $value, $this->fields);
    }
}
