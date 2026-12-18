<?php

namespace Tests\Feature;

use App\Business\BusinessCommand;
use App\Business\Procedure;
use App\Business\ReportQuery;
use App\BusinessIdentity\StaffVerifier;
use App\Models\StaffBinding;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ProcedureAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function rejected(): iterable
    {
        foreach (['guest', 'missing', 'suspended', 'revoked', 'stale', 'role'] as $reason) {
            yield $reason => [$reason];
        }
    }

    #[DataProvider('rejected')]
    public function test_command_never_connects(string $reason): void
    {
        $this->mock(StaffVerifier::class)->shouldNotReceive('inspect');
        $user = User::factory()->create();
        if ($reason !== 'guest') {
            $this->actingAs($user);
        }
        if ($reason !== 'missing') {
            $binding = StaffBinding::forceCreate(['user_id' => $user->id, 'credential_ref' => $reason === 'role' ? 'integration-reader' : 'integration-admin',
                'staff_id' => match ($reason) {
                    'role' => '11','stale' => '21',default => '20'
                },
                'expected_role' => $reason === 'role' ? 'library_analyst' : 'library_admin', 'status' => 'active']);
            if ($reason === 'revoked') {
                $binding->revoke();
            }
        }
        if ($reason === 'suspended') {
            User::whereKey($user->id)->update(['suspended_at' => now()]);
        }
        $this->expectException(AuthorizationException::class);
        BusinessCommand::run(Procedure::SuspendMember, ['member_id' => '1', 'reference' => null]);
    }

    public function test_cannot_dispatch_a_write_as_a_report(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ReportQuery::fetch(Procedure::RecordPayment, []);
    }
}
