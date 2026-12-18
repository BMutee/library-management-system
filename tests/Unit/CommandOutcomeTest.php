<?php

namespace Tests\Unit;

use App\Business\CommandContext;
use App\Business\CommandOutcome as Outcome;
use App\Business\Procedure;
use App\Business\ProcedureInput;
use App\Business\ProcedureResult;
use App\Infrastructure\BusinessDatabase\BusinessDatabaseException as Failure;
use App\Infrastructure\BusinessDatabase\LocalCredentialProvider;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CommandOutcomeTest extends TestCase
{
    private function input(): ProcedureInput
    {
        return new ProcedureInput(Procedure::RecordPayment, ['member_id' => '20', 'fine_id' => '8', 'amount' => '1.75', 'method' => 'cash', 'receipt' => 'sensitive-marker', 'reference' => null]);
    }

    public function test_unique_correlation_and_minimal_operational_fields(): void
    {
        $input = $this->input();
        $context = CommandContext::capture($input, '22', 'dispatch');
        $this->assertTrue(Str::isUuid($context->reference));
        $this->assertSame($context->reference, $input->bindings('22')[6]);
        $this->assertNotSame($context->reference, $this->input()->values['reference']);
        $this->assertSame(['operation', 'reference', 'actor', 'target', 'stage', 'utc'], array_keys($context->metadata()));
        $this->assertStringNotContainsString('sensitive-marker', json_encode($context->metadata()));
        $this->assertSame('8', $context->target);
        $this->assertSame('22', $context->actor);
        $this->expectException(InvalidArgumentException::class);
        CommandContext::reference('a-person@example.invalid');
    }

    public static function errors(): array
    {
        return [
            ['45017', 1644, Outcome::Rejected, true],
            ['45001', 1644, Outcome::Rejected, false],
            ['40001', 1213, Outcome::RolledBack, true],
            ['HY000', 1205, Outcome::RolledBack, true],
            ['HY000', 2013, Outcome::Unknown, false],
            ['HY000', 9999, Outcome::Unknown, false],
        ];
    }

    #[DataProvider('errors')]
    public function test_server_evidence(string $state, int $number, Outcome $expected, bool $rolledBack): void
    {
        $driver = new \PDOException('private');
        $driver->errorInfo = [$state, $number];
        $exception = Failure::procedure($driver, true, CommandContext::capture($this->input(), '22', 'dispatch'));
        $this->assertSame($expected, Outcome::failure($exception));
        $this->assertSame($rolledBack, $exception->confirmedRollback());
        $this->assertFalse(Failure::procedure($driver, false)->confirmedRollback());
        $this->assertNull($exception->getPrevious());
    }

    public function test_post_commit_failure_and_unknown_are_distinct(): void
    {
        $input = $this->input();
        $context = CommandContext::capture($input, '22', 'fetch');
        $this->assertSame(Outcome::BeforeDispatch, Outcome::failure(new InvalidArgumentException));
        $this->assertSame(Outcome::Unknown, Failure::interrupted($context, false)->outcome);
        foreach (['fetch', 'map', 'postcheck', 'release'] as $stage) {
            $failure = Failure::interrupted(CommandContext::capture($input, '22', $stage), true);
            $this->assertSame(Outcome::ResultFailed, $failure->outcome);
            $this->assertFalse($failure->confirmedRollback());
            $this->assertSame($stage, $failure->context->stage);
        }
        $page = ProcedureResult::map(Procedure::RecordPayment, [[['payment_id' => 11, 'remaining_balance' => '4.25', 'replayed' => 1]]]);
        $this->assertNull($page->outcome());
        $result = $page->committed(CommandContext::capture($input, '22', 'complete'));
        $this->assertSame(Outcome::Committed, $result->outcome());
        $this->assertTrue($result->rows[0]['replayed']);
        $this->assertStringNotContainsString($context->reference, json_encode($result));
    }

    public function test_provider_exit_codes_expose_only_categories(): void
    {
        foreach ([0 => 'parse', 11 => 'file', 12 => 'reparse', 13 => 'decrypt', 14 => 'pipe', -1 => 'exit', 255 => 'exit'] as $exit => $expected) {
            $this->assertSame($expected, LocalCredentialProvider::category($exit));
        }
    }
}
