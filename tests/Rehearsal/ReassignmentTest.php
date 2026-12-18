<?php

namespace Tests\Rehearsal;

use App\Infrastructure\BusinessDatabase as B;
use App\Models\StaffBinding;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PDO;
use Tests\TestCase;
use WeakReference;

final class ReassignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_role_reassignment(): void
    {
        $this->assertSame('031', getenv('LIBRARY_ACTOR_REHEARSAL'));
        $this->assertSame(':memory:', app('db')->connection()->getDatabaseName());
        $stage = getenv('LIBRARY_REHEARSAL_STAGE');
        $this->assertContains($stage, ['original', 'changed', 'role']);
        $guard = new class extends B\DatabaseEnvironmentGuard
        {
            public WeakReference $handle;

            public function verify(PDO $pdo, B\BusinessConnectionIdentity $identity, int $limit): int
            {
                $verified = parent::verify($pdo, $identity, $limit);
                $this->handle = WeakReference::create($pdo);

                return $verified;
            }
        };
        app()->instance(B\DatabaseEnvironmentGuard::class, $guard);
        $user = User::factory()->create();
        $this->actingAs($user);
        StaffBinding::forceCreate(['user_id' => $user->id, 'credential_ref' => 'test-reassignment', 'staff_id' => '14', 'expected_role' => 'library_analyst', 'status' => 'active']);
        $called = false;
        $callback = function () use (&$called) {
            $called = true;
        };
        if (Gate::allows('business', ['view.library_catalog'])) {
            $callback();
        }
        $this->assertSame($stage === 'original', $called);
        $this->assertNull($guard->handle->get());
    }
}
