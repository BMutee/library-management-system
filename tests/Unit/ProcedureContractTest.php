<?php

namespace Tests\Unit;

use App\Business\Procedure as P;
use App\Business\ProcedureInput;
use App\Business\ProcedureResult;
use App\Infrastructure\BusinessDatabase\BusinessDatabaseException;
use App\Infrastructure\BusinessDatabase\Failure;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class ProcedureContractTest extends TestCase
{
    public static function procedures(): iterable
    {
        foreach (P::cases() as $p) {
            yield $p->value => [$p];
        }
    }

    #[DataProvider('procedures')]
    public function test_signature_inputs_and_return_shape(P $p): void
    {
        $folder = dirname(__DIR__, 3).'/docs/phase-02/';
        $inv = json_decode(file_get_contents($folder.'inventory.json'), true, flags: JSON_THROW_ON_ERROR);
        $params = array_values(array_filter($inv['parameters'], fn ($r) => $r['SPECIFIC_NAME'] === $p->value));
        $spec = $p->contract();
        $this->assertSame($p->value, $p->permission()->interfaceName());
        $this->assertSame(array_column($params, 'PARAMETER_NAME'), array_map(fn ($k) => 'p_'.$k, array_keys($spec['inputs'])));
        $this->assertSame(array_column($params, 'DTD_IDENTIFIER'), array_values(array_map(fn ($v) => rtrim($v, '?'), $spec['inputs'])));
        $this->assertSame(['IN'], array_values(array_unique(array_column($params, 'PARAMETER_MODE'))));
        $args = [];
        foreach ($spec['inputs'] as $k => $type) {
            if ($k === 'staff_id') {
                continue;
            }
            $args[$k] = match (true) {
                str_ends_with($type, '?') => null,
                $k === 'method' => 'cash',$k === 'new_condition' => 'repair',
                $k === 'valid_until' || $k === 'end_at' || $k === 'as_of' => '2024-03-01T00:00:00.000000Z',
                $type === 'datetime(6)' => '2024-02-29T00:00:00.123456Z',
                str_starts_with($type, 'decimal') => '9999999999.99',
                str_ends_with($k, '_id') => '18446744073709551615',
                str_starts_with($type, 'varchar') => 'test',default => 1
            };
        }
        $input = new ProcedureInput($p, array_reverse($args, true));
        $this->assertSame(array_keys($args), array_keys($input->values));
        $this->assertCount(count($params), $input->bindings('42'));
        if (! $p->report()) {
            $this->assertSame('42', $input->bindings('42')[0]);
        } else {
            $this->assertSame(array_values($input->values), $input->bindings('42'));
        }
        $row = [];
        foreach ($spec['fields'] as $k => $type) {
            $row[$k] = match (true) {
                str_ends_with($type, '?') => null,
                $k === 'run_id' => 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',
                $k === 'status' => $p === P::CreateReservation ? 'waiting' : 'cancelled',
                $k === 'service_state' => 'lost',
                $type === 'datetime(6)' => '2024-02-29 12:00:00.000099',
                $type === 'date' => '2024-02-01',
                str_starts_with($type, 'decimal') => '12345678901234567890.01',
                str_starts_with($type, 'varchar') => 'example',
                str_ends_with($k, '_id') => '18446744073709551615',
                default => 1
            };
        }
        $result = ProcedureResult::map($p, [[$row]]);
        $this->assertCount(1, $result->rows);
        $wire = json_encode($result, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('milliseconds', $wire);
        if ($p === P::RecordPayment) {
            $this->assertSame('12345678901234567890.01', $result->rows[0]['remaining_balance']);
            $this->assertSame('18446744073709551615', $result->rows[0]['payment_id']);
            $this->assertTrue($result->rows[0]['replayed']);
        }
        if ($p === P::IssueBook) {
            $this->assertSame('2024-02-29T12:00:00.000099Z', $result->rows[0]['due_at']);
        }
        $this->expectException(InvalidArgumentException::class);
        new ProcedureInput($p, $args + ['staff_id' => '42']);
    }

    public function test_invalid_values(): void
    {
        $this->assertCount(25, P::cases());
        $this->assertNull(P::tryFrom('sp_get_current_staff_identity'));
        $this->assertNull(P::tryFrom('sp_require_staff'));
        $this->assertNull(P::tryFrom('sp_issue_book();'));
        $args = ['fine_id' => '1', 'member_id' => '2', 'amount' => '3.00', 'method' => 'cash', 'receipt' => 'x', 'reference' => null];
        foreach ([['amount' => 1.5], ['amount' => '0.00'], ['amount' => '0.001'], ['amount' => '1e2'], ['amount' => '10000000000.00'], ['method' => 'other'], ['receipt' => str_repeat('x', 65)], ['fine_id' => null], ['fine_id' => '18446744073709551616'], ['member_id' => '01'], ['member_id' => 1]] as $change) {
            $this->reject(P::RecordPayment, $change + $args);
        }
        $this->reject(P::RecordPayment, []);
        $edition = ['edition_id' => null, 'book_id' => '1', 'publisher_id' => null, 'language_id' => '1', 'title' => 'test', 'edition_statement' => null, 'isbn' => '978-0-306-40615-7', 'year' => 2026, 'reference' => null];
        $this->assertSame('9780306406157', (new ProcedureInput(P::SaveBookEdition, $edition))->values['isbn']);
        $this->reject(P::SaveBookEdition, ['isbn' => '9780306406158'] + $edition);
        $this->reject(P::SaveBookEdition, ['isbn' => str_repeat('-', 256).'9780306406157'] + $edition);
        $this->reject(P::ReportBranchPerformance, ['branch_id' => null, 'start_at' => '2024-01-01T00:00:00.000000Z', 'end_at' => '2025-01-01T00:00:00.000001Z']);
        $this->reject(P::ReportLibrarySnapshot, ['as_of' => '2025-02-29T00:00:00.000000Z']);
        $this->reject(P::ReportLibrarySnapshot, ['as_of' => '2024-02-29 00:00:00']);
        $this->reject(P::ReportMaintenanceDeferrals, ['limit' => 501]);
        $this->reject(P::ReportBranchPerformance, ['branch_id' => null, 'start_at' => '2022-01-01T00:00:00.000000Z', 'end_at' => '2024-01-01T00:00:00.000000Z']);
    }

    private function reject(P $p, array $args): void
    {
        try {
            new ProcedureInput($p, $args);
            self::fail();
        } catch (InvalidArgumentException $e) {
            $this->assertSame('Invalid procedure arguments.', $e->getMessage());
        }
    }

    public function test_empty_unexpected_and_malformed_results(): void
    {
        $this->assertSame([], ProcedureResult::map(P::ReportSystemAudit, [[]])->rows);
        foreach ([[], [[]], [[], []], [[['member_id' => '0']]], [[['member_id' => '1', 'extra' => true]]], [[['member_id' => '1'], ['member_id' => '2']]]] as $sets) {
            try {
                ProcedureResult::map(P::RegisterMember, $sets);
                self::fail();
            } catch (UnexpectedValueException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_write_failure_categories(): void
    {
        foreach ([['45003', 1644, Failure::Identity], ['45021', 1644, Failure::Missing], ['45017', 1644, Failure::Conflict], ['45023', 1644, Failure::Validation], ['23000', 1452, Failure::Constraint], ['40001', 1213, Failure::Deadlock], ['HY000', 1205, Failure::Timeout], ['HY000', 2013, Failure::UnknownOutcome]] as [$state,$native,$kind]) {
            $raw = new \PDOException('sensitive');
            $raw->errorInfo = [$state, $native];
            $e = BusinessDatabaseException::procedure($raw, true);
            $this->assertSame($kind, $e->reason);
            $this->assertSame([$state, $native], $e->diagnostics());
            $this->assertSame($kind !== Failure::UnknownOutcome, $e->confirmedRollback());
            $this->assertNull($e->getPrevious());
            $this->assertStringNotContainsString('sensitive', $e->getMessage());
        }
    }
}
