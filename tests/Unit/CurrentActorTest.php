<?php

namespace Tests\Unit;

use App\Infrastructure\BusinessDatabase\BusinessDatabaseException;
use App\Infrastructure\BusinessDatabase\CurrentActor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CurrentActorTest extends TestCase
{
    public static function invalid(): array
    {
        $row = ['staff_id' => '11', 'role_code' => 'reporting'];
        $cases = [[], [[]], [[$row, $row]], [[$row], [$row]], [[$row], []], [[$row + ['name' => 'other']]], [['staff_id' => '11']]];
        foreach ([null, 11, 0, '0', '01', '-1', '1e5', '18446744073709551616', "11\n"] as $value) {
            $cases[] = [[['staff_id' => $value, 'role_code' => 'reporting']]];
        }
        $cases[] = [[['staff_id' => '11', 'role_code' => 'owner']]];

        return array_map(fn ($sets) => [$sets], $cases);
    }

    #[DataProvider('invalid')]
    public function test_bad_rowsets_fail_closed(array $sets): void
    {
        $this->expectException(BusinessDatabaseException::class);
        CurrentActor::fromResults($sets);
    }

    public function test_maximum_unsigned_decimal_text(): void
    {
        $actor = CurrentActor::fromResults([[['staff_id' => '18446744073709551615', 'role_code' => 'admin']]]);
        $this->assertSame('18446744073709551615', $actor->staffId);
    }
}
