<?php

namespace Tests\Feature;

use App\Business\View;
use App\Business\ViewQuery;
use App\BusinessIdentity\BusinessPermission;
use App\BusinessIdentity\CredentialReference;
use App\BusinessIdentity\StaffEvidence;
use App\BusinessIdentity\StaffVerifier;
use App\Infrastructure\BusinessDatabase\BusinessDatabaseException;
use App\Infrastructure\BusinessDatabase\Failure;
use App\Models\StaffBinding;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class BusinessAccessTest extends TestCase
{
    use RefreshDatabase;

    private function binding(User $user, array $changes = []): StaffBinding
    {
        return StaffBinding::forceCreate($changes + ['user_id' => $user->id, 'credential_ref' => 'integration-reader', 'status' => 'active', 'expected_role' => 'library_analyst', 'staff_id' => '11']);
    }

    private function allowed(): bool
    {
        return Gate::allows('business', [BusinessPermission::ViewLibraryCatalog]);
    }

    private function proof(): StaffEvidence
    {
        return new StaffEvidence(CredentialReference::Reader, '11', 'reporting', true, true, true);
    }

    public function test_verified_binding_with_injected_proof_and_no_client_override(): void
    {
        $this->binding($user = User::factory()->create());
        $this->mock(StaffVerifier::class)->shouldReceive('inspect')->once()->with(CredentialReference::Reader)->andReturn($this->proof());
        Route::get('/_test/business', fn () => response()->noContent($this->allowed() ? 204 : 403));
        $this->actingAs($user)->get('/_test/business?staff_id=12&role=library_admin&credential_ref=integration-audit')->assertNoContent();
        $this->assertFalse(Gate::allows('business', ['view.audit_inspection']));
        $this->assertFalse(Gate::allows('business', ['write.issue_book']));
        $this->assertFalse(Gate::allows('business', ['infrastructure.current_actor']));
    }

    public static function deniedLocally(): array
    {
        return array_map(fn ($x) => [$x], ['guest', 'missing-user', 'other-user', 'missing-binding', 'inactive', 'suspended', 'revoked', 'unverified', 'role', 'id', 'reference', 'unknown', 'internal', 'forged']);
    }

    #[DataProvider('deniedLocally')]
    public function test_denial_before_connection(string $reason): void
    {
        $this->mock(StaffVerifier::class)->shouldNotReceive('inspect');
        $user = User::factory()->create();
        if ($reason !== 'guest') {
            $this->actingAs($user);
        }
        if ($reason === 'missing-user') {
            User::whereKey($user->id)->delete();
        } elseif ($reason !== 'missing-binding') {
            $binding = $this->binding($user, match ($reason) {
                'inactive' => ['status' => 'inactive'],
                'role' => ['expected_role' => 'library_admin'],
                'id' => ['staff_id' => '12'],
                'reference' => ['credential_ref' => 'untrusted'],
                default => [],
            });
            if ($reason === 'revoked') {
                $binding->revoke();
            }
        }
        if ($reason === 'suspended') {
            User::whereKey($user->id)->update(['suspended_at' => now()]);
        }
        if ($reason === 'unverified') {
            User::whereKey($user->id)->update(['email_verified_at' => null]);
        }
        if ($reason === 'forged') {
            request()->merge(['role' => 'library_admin', 'staff_id' => '11', 'credential_ref' => 'integration-reader']);
            StaffBinding::query()->update(['status' => 'inactive']);
        }
        $this->assertFalse(match ($reason) {
            'unknown' => Gate::allows('business', ['no.such.permission']),
            'internal' => Gate::allows('business', ['fn_authenticated_staff_id']),
            'other-user' => Gate::forUser(User::factory()->create())->allows('business', ['view.library_catalog']),
            default => $this->allowed()
        });
        if (! in_array($reason, ['other-user', 'unknown', 'internal'], true)) {
            $this->expectException(AuthorizationException::class);
            ViewQuery::page(View::LibraryCatalog);
        }
    }

    public static function mismatch(): array
    {
        return [['12', 'reporting', true, true, true], ['11', 'audit', true, true, true],
            [null, null, null, null, true], ['11', 'reporting', false, true, true], ['11', 'reporting', true, false, true],
            ['11', 'reporting', true, true, false], ['11', 'reporting', true, true, true, CredentialReference::Audit]];
    }

    #[DataProvider('mismatch')]
    public function test_incomplete_or_stale_evidence(?string $staff, ?string $code, ?bool $active, ?bool $enabled, bool $grants, CredentialReference $ref = CredentialReference::Reader): void
    {
        $this->binding($user = User::factory()->create());
        $this->actingAs($user);
        $this->mock(StaffVerifier::class)->shouldReceive('inspect')->once()->andReturn(new StaffEvidence($ref, $staff, $code, $active, $enabled, $grants));
        $this->assertFalse($this->allowed());
    }

    public function test_credential_revoked_after_success(): void
    {
        $this->binding($user = User::factory()->create());
        $this->actingAs($user);
        $mock = $this->mock(StaffVerifier::class);
        $mock->shouldReceive('inspect')->once()->andReturn($this->proof());
        $mock->shouldReceive('inspect')->once()->andThrow(new BusinessDatabaseException(Failure::Authentication));
        $this->assertTrue($this->allowed());
        $this->assertFalse($this->allowed());
    }

    public function test_revocation_during_verification_prevents_return_and_new_scopes(): void
    {
        $binding = $this->binding($user = User::factory()->create());
        $this->actingAs($user);
        $this->mock(StaffVerifier::class)->shouldReceive('inspect')->once()->andReturnUsing(function () use ($binding) {
            $binding->revoke();

            return $this->proof();
        });
        $this->assertFalse($this->allowed());
        $this->assertFalse($this->allowed());
    }

    public static function duplicates(): array
    {
        return [['staff_id'], ['user_id'], ['credential_ref']];
    }

    #[DataProvider('duplicates')]
    public function test_unique_binding(string $key): void
    {
        $binding = $this->binding(User::factory()->create());
        $this->expectException(QueryException::class);
        $this->binding(User::factory()->create(), [$key => $binding->$key] + ['staff_id' => '12', 'credential_ref' => 'integration-audit']);
    }

    public function test_switching_authenticated_users_and_changing_roles_never_reuses_proof(): void
    {
        $this->binding($reader = User::factory()->create());
        $binding = $this->binding($auditor = User::factory()->create(), [
            'credential_ref' => 'integration-audit', 'staff_id' => '12', 'expected_role' => 'library_auditor',
        ]);
        $mock = $this->mock(StaffVerifier::class);
        $mock->shouldReceive('inspect')->once()->with(CredentialReference::Reader)->andReturn($this->proof());
        $mock->shouldReceive('inspect')->once()->with(CredentialReference::Audit)->andReturn(
            new StaffEvidence(CredentialReference::Audit, '12', 'audit', true, true, true));
        $this->actingAs($reader);
        $this->assertTrue($this->allowed());
        $this->actingAs($auditor);
        $this->assertFalse($this->allowed());
        $this->assertTrue(Gate::allows('business', ['view.audit_inspection']));
        $binding->forceFill(['expected_role' => 'library_analyst'])->saveOrFail();
        $this->assertFalse($this->allowed());
        $this->assertFalse(Gate::allows('business', ['view.audit_inspection']));
    }

    public function test_uint64_binding_remains_exact_and_private(): void
    {
        $binding = $this->binding(User::factory()->create(), ['staff_id' => '18446744073709551615']);
        $this->assertSame('18446744073709551615', $binding->fresh()->staff_id);
        $this->assertArrayNotHasKey('credential_ref', $binding->toArray());
        $this->assertArrayNotHasKey('staff_id', $binding->toArray());
        $this->expectException(QueryException::class);
        $binding->forceFill(['staff_id' => '18446744073709551616'])->saveOrFail();
    }
}
