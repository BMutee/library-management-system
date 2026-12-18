<?php

namespace App\Business;

use InvalidArgumentException;

final readonly class Criteria
{
    /** @param array<string, string|bool|null> $filters */
    public function __construct(
        public array $filters = [],
        public ?string $searchField = null,
        public ?string $term = null,
        public ?string $dateField = null,
        public ?string $from = null,
        public ?string $through = null,
        public ?string $sort = null,
        public bool $descending = false,
        public int $page = 1,
        public int $size = 25,
    ) {
        if ($page < 1 || $size < 1 || $size > 100 || $page - 1 > intdiv(10000, $size)
            || ($searchField === null) !== ($term === null)
            || ($term !== null && (! preg_match('/\A[^\p{C}]{1,100}\z/u', $term) || ! preg_match('/\S/u', $term)))
            || ($dateField === null) !== ($from === null && $through === null)
            || ($from !== null && $through !== null && $from > $through)
            || ($descending && $sort === null)) {
            throw new InvalidArgumentException('Invalid query criteria.');
        }
        foreach ([$from, $through] as $date) {
            if ($date !== null && (! preg_match('/^[1-9]\d{3}-\d\d-\d\d$/D', $date)
                || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8), (int) substr($date, 0, 4)))) {
                throw new InvalidArgumentException('Invalid date.');
            }
        }
    }
}
