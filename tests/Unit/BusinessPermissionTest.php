<?php

namespace Tests\Unit;

use App\BusinessIdentity\BusinessPermission;
use App\BusinessIdentity\BusinessRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BusinessPermissionTest extends TestCase
{
    public static function combinations(): iterable
    {
        foreach (BusinessRole::cases() as $role) {
            yield $role->value.' actor' => [substr($role->value, 8), 'sp_get_current_staff_identity', 'A'];
        }
        $path = dirname(__DIR__, 3).'/docs/phase-02/permission-tests.md';
        foreach (file($path) as $line) {
            if (! str_starts_with($line, '| ')) {
                continue;
            }
            $cells = array_map('trim', explode('|', trim($line, " |\r\n")));
            $name = array_shift($cells);
            if ($name === 'Interface') {
                $roles = $cells;

                continue;
            }
            foreach (array_combine($roles, $cells) as $role => $decision) {
                yield $role.' '.$name => [$role, $name, $decision];
            }
        }
    }

    #[DataProvider('combinations')]
    public function test_role_interface_pair(string $role, string $object, string $decision): void
    {
        $lookup = array_column(BusinessPermission::cases(), null, 'name');
        $matches = array_filter($lookup, fn ($permission) => $permission->interfaceName() === $object);
        $this->assertCount(1, $matches);
        $this->assertSame($decision, reset($matches)->allows(BusinessRole::from('library_'.$role)) ? 'A' : 'D');
    }

    public function test_closed_surface(): void
    {
        $this->assertCount(348, iterator_to_array(self::combinations()));
        $this->assertCount(58, BusinessPermission::cases());
        $this->assertCount(6, BusinessRole::cases());
        $count = 0;
        foreach (BusinessRole::cases() as $role) {
            foreach (BusinessPermission::cases() as $permission) {
                $count += (int) $permission->allows($role);
            }
        }
        $this->assertSame(141, $count);
        foreach (['sp_begin_write', 'fn_authenticated_staff_id', 'users', 'audit_logs', 'admin', 'unknown'] as $name) {
            $this->assertNull(BusinessPermission::tryFrom($name));
        }
    }
}
