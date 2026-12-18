<?php

namespace App\Business;

use JsonSerializable;

final readonly class ViewPage implements JsonSerializable
{
    /** @var list<ViewRow> */
    public array $rows;

    public bool $hasMore;

    public int $page;

    public int $size;

    public function __construct(array $rows, Criteria $criteria, public float $readMilliseconds)
    {
        $this->size = $criteria->size;
        $this->page = $criteria->page;
        $this->hasMore = count($rows) > $this->size;
        $this->rows = array_slice($rows, 0, $this->size);
    }

    public function jsonSerialize(): array
    {
        return ['rows' => $this->rows, 'page' => $this->page, 'size' => $this->size, 'hasMore' => $this->hasMore];
    }
}
