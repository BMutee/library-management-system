<?php

namespace Tests\Unit;

use App\Business\Criteria;
use App\Business\View;
use App\Business\ViewRepository;
use App\Business\ViewRow;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class ViewContractTest extends TestCase
{
    public static function views(): iterable
    {
        foreach (View::cases() as $view) {
            yield $view->value => [$view];
        }
    }

    #[DataProvider('views')]
    public function test_exact_projection_and_shape(View $view): void
    {
        $manifest = json_decode(file_get_contents(dirname(__DIR__, 3).'/docs/phase-02/view-coverage.json'), true, flags: JSON_THROW_ON_ERROR)[$view->value];
        $this->assertSame($view->value, $view->permission()->interfaceName());
        $this->assertSame($manifest['contract'], $view->contract());
        $fields = $view->contract()['fields'];
        $plan = new ViewRepository($view, new Criteria);
        $this->assertStringStartsWith('SELECT '.implode(', ', array_keys($fields)).' FROM '.$view->value.' ', $plan->sql);
        $this->assertSame([26, 0], $plan->bindings);
        $raw = [];
        foreach ($fields as $k => $type) {
            $raw[$k] = match (true) {
                $k === 'totals' => '{"fine_count":1,"received_afn":0.01,"assessed_afn":12345678901234567890.50,"outstanding_afn":12345678901234567890.49}',
                $k === 'run_id' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
                $k === 'status' => 'succeeded',$k === 'service_state' => 'repair',$k === 'isbn_13' => '9781234567897',
                str_contains($type, 'int') => 1,str_starts_with($type, 'decimal') => '20.50',
                str_starts_with($type, 'datetime') => '2026-02-28 12:23:34.123456',
                str_starts_with($type, 'date') => '2026-02-01',str_starts_with($type, 'json') => '{}',default => 'text'
            };
        }
        $mapped = ViewRow::map($view, $raw);
        $wire = json_encode($mapped, JSON_THROW_ON_ERROR);
        foreach ($fields as $k => $type) {
            if (str_ends_with($type, '?')) {
                $raw[$k] = null;
            }
            if (ViewRow::flag($k)) {
                $this->assertTrue($mapped->fields[$k]);
            }
        }
        $this->assertSame(array_keys($fields), array_keys(ViewRow::map($view, $raw)->fields));
        if ($view === View::FinancialSummary) {
            $this->assertStringContainsString('"12345678901234567890.50"', $wire);
        }
        $this->expectException(UnexpectedValueException::class);
        ViewRow::map($view, $raw + ['extra' => 0]);
    }

    public function test_bound_literals_and_offsets(): void
    {
        $query = new ViewRepository(View::LibraryCatalog, new Criteria(['publisher_id' => null, 'book_id' => '18446744073709551615'], 'edition_title', "x!'%_ OR 1=1", sort: 'edition_title', descending: true, page: 101, size: 100));
        $this->assertStringContainsString('publisher_id IS NULL', $query->sql);
        $this->assertStringContainsString('ORDER BY edition_title DESC, book_edition_id LIMIT ? OFFSET ?', $query->sql);
        $this->assertStringNotContainsString('OR 1=1', $query->sql);
        $this->assertSame(['18446744073709551615', "%x!!'!%!_ OR 1=1%", 101, 10000], $query->bindings);
    }

    public static function bad(): iterable
    {
        foreach ([['page' => 0], ['page' => PHP_INT_MAX], ['size' => 0], ['size' => 101], ['sort' => 'edition_title;'], ['term' => 'x'], ['searchField' => 'isbn_13', 'term' => 'a'], ['searchField' => 'edition_title', 'term' => str_repeat('a', 101)], ['filters' => ['book_id' => null]], ['filters' => ['book_id' => '00']], ['filters' => ['book_id' => '18446744073709551616']], ['filters' => ['book_id' => 1.0]], ['filters' => ['book_id OR 1' => null]], ['dateField' => 'a', 'from' => '2025-02-29'], ['dateField' => 'a', 'from' => '2025-02-02', 'through' => '2025-01-01']] as $args) {
            yield [$args];
        }
    }

    #[DataProvider('bad')]
    public function test_invalid_criteria(array $args): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ViewRepository(View::LibraryCatalog, new Criteria(...$args));
    }

    public function test_bad_values_are_rejected(): void
    {
        foreach ([[View::AvailableInventory, ['1', '{']], [View::AvailableInventory, ['1', '[]']], [View::FinancialSummary, ['1', '{}']], [View::CopyConditionSummary, [1, 'unknown', 1]], [View::MaintenanceBacklog, [null, 2]], [View::MaintenanceBacklog, ['2026-02-29 00:00:00.000000', 0]], [View::MonthlyFinancialSummary, ['2026-01-01', 1, 1.25, '0.00']], [View::FinancialSummary, [null, null]]] as [$view,$values]) {
            try {
                ViewRow::map($view, array_combine(array_keys($view->contract()['fields']), $values));
                self::fail();
            } catch (UnexpectedValueException $e) {
                $this->assertSame('Invalid business result.', $e->getMessage());
            }
        }
    }
}
