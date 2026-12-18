<?php

namespace App\BusinessIdentity;

use App\Infrastructure\BusinessDatabase\BusinessConnectionManager;
use App\Infrastructure\BusinessDatabase\BusinessDatabaseConfig;
use App\Infrastructure\BusinessDatabase\BusinessDatabaseException;
use App\Infrastructure\BusinessDatabase\BusinessSession;
use App\Infrastructure\BusinessDatabase\DatabaseEnvironmentGuard;
use App\Infrastructure\BusinessDatabase\Failure;
use App\Infrastructure\BusinessDatabase\LocalCredentialProvider;

final readonly class RestrictedStaffVerifier implements StaffVerifier
{
    public function __construct(private BusinessDatabaseConfig $config, private DatabaseEnvironmentGuard $guard) {}

    public function inspect(CredentialReference $reference, ?\Closure $verified = null): StaffEvidence
    {
        $identity = $reference->identity();
        $manager = new BusinessConnectionManager($this->config, new LocalCredentialProvider($identity), $this->guard);

        return $manager->within(function (BusinessSession $session) use ($identity, $reference, $verified) {
            $role = BusinessRole::from($identity->role());
            $actor = $session->currentActor();
            if ($actor->staffId !== $reference->expectedStaffId() || $actor->roleCode !== $role->code()) {
                throw new BusinessDatabaseException(Failure::Identity);
            }
            $actual = $session->effectiveGrants($identity);
            $account = sprintf('`%s`@`localhost`', $identity->value);
            $expected = ["GRANT USAGE ON *.* TO $account", sprintf('GRANT `%s`@`%%` TO %s', $role->value, $account)];
            foreach (BusinessPermission::cases() as $permission) {
                if ($permission->allows($role)) {
                    $prefix = str_starts_with($permission->value, 'view.') ? 'SELECT ON' : 'EXECUTE ON PROCEDURE';
                    $expected[] = sprintf('GRANT %s `library_db`.`%s` TO %s', $prefix, $permission->interfaceName(), $account);
                }
            }
            sort($expected);
            sort($actual);

            // Detect a reassignment between reads. This is a point-in-time check.
            $confirmed = $session->currentActor();
            if ($actual !== $expected || $confirmed->staffId !== $actor->staffId || $confirmed->roleCode !== $actor->roleCode) {
                throw new BusinessDatabaseException(Failure::Identity);
            }

            $proof = new StaffEvidence($reference, $actor->staffId, $actor->roleCode, true, true, true);
            $verified?->__invoke($proof, $session);

            return $proof;
        });
    }
}
