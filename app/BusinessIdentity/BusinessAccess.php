<?php

namespace App\BusinessIdentity;

use App\Business\ProcedureGateway;
use App\Business\ViewQuery;
use App\Infrastructure\BusinessDatabase\BusinessDatabaseException;
use App\Infrastructure\BusinessDatabase\BusinessSession;
use App\Models\StaffBinding;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

final readonly class BusinessAccess
{
    public function __construct(private StaffVerifier $verifier) {}

    public function allows(User $user, mixed $ability = null, ViewQuery|ProcedureGateway|null $read = null): bool
    {
        $permission = $ability instanceof BusinessPermission ? $ability : (is_string($ability) ? BusinessPermission::tryFrom($ability) : null);
        if (! $permission || ($read instanceof ViewQuery && $read->view->permission() !== $permission) || ($read instanceof ProcedureGateway && $read->permission() !== $permission) || $permission === BusinessPermission::InfrastructureCurrentActor || ! $this->authenticated($user)) {
            return false;
        }

        $binding = $this->binding($user);
        if (! $binding) {
            return false;
        }
        $role = BusinessRole::tryFrom($binding->expected_role);
        $reference = CredentialReference::tryFrom($binding->credential_ref);
        if (! $role || ! $reference || ! $permission->allows($role)
            || $reference->identity()->role() !== $role->value
            || $reference->expectedStaffId() !== $binding->staff_id) {
            return false;
        }

        $valid = fn (StaffEvidence $proof) => $proof->reference === $reference && $proof->grantsMatch && $proof->mappingActive && $proof->staffActive
            && $proof->staffId === $binding->staff_id && $proof->roleCode === $role->code()
            && $this->authenticated($user) && $this->binding($user)?->getAttributes() === $binding->getAttributes();

        try {
            if ($read === null) {
                return $valid($this->verifier->inspect($reference));
            }
            $ran = false;
            $proof = $this->verifier->inspect($reference, function (StaffEvidence $proof, BusinessSession $session) use ($valid, $read, &$ran) {
                if ($valid($proof)) {
                    if ($read instanceof ProcedureGateway) {
                        $read->execute($session, $proof);
                    } else {
                        $read->execute($session);
                    }
                    $ran = true;
                }
            });

            return $ran && $valid($proof);
        } catch (BusinessDatabaseException $e) {
            if ($read) {
                throw $e;
            }

            return false;
        }
    }

    private function authenticated(User $user): bool
    {
        return $user->exists && Auth::guard('web')->id() === $user->getAuthIdentifier();
    }

    private function binding(User $user): ?StaffBinding
    {
        return StaffBinding::query()->select('staff_bindings.*')
            ->join('users', 'users.id', '=', 'staff_bindings.user_id')
            ->where('user_id', $user->getKey())->whereNotNull('users.email_verified_at')
            ->whereNull('users.suspended_at')->where('status', 'active')->whereNull('revoked_at')->first();
    }
}
