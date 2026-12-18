<?php

namespace App\Business;

use App\BusinessIdentity\BusinessPermission;
use App\BusinessIdentity\StaffEvidence;
use App\Infrastructure\BusinessDatabase\BusinessDatabaseException;
use App\Infrastructure\BusinessDatabase\BusinessSession;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Throwable;

/** Single-use gate request. Never return a verified session to a caller. */
final class ProcedureGateway
{
    private ?BusinessSession $scope = null;

    private ?ProcedureResult $result = null;

    private bool $open = true;

    private function __clone() {}

    private function __construct(private readonly ProcedureInput $input) {}

    public static function dispatch(#[\SensitiveParameter] ProcedureInput $input): ProcedureResult
    {
        $request = new self($input);
        try {
            Gate::authorize('business', [$request->permission(), $request]);

            return $request->result ?? throw new LogicException('No procedure result.');
        } catch (Throwable $e) {
            // A post-call binding change must never look like a safe retry.
            if ($request->result && ! $input->procedure->report()) {
                throw BusinessDatabaseException::interrupted(CommandContext::capture($input, $request->result->context->actor, 'release'), true);
            }
            throw $e;
        } finally {
            $request->open = false;
        }
    }

    public function permission(): BusinessPermission
    {
        return $this->input->procedure->permission();
    }

    /** @internal */
    public function execute(BusinessSession $session, StaffEvidence $proof): void
    {
        if (! $this->open) {
            throw new LogicException('Expired procedure scope.');
        }
        $this->open = false;
        $this->scope = $session;
        try {
            $this->result = $session->call($this, $proof);
        } finally {
            $this->scope = null;
        }
    }

    public function consume(BusinessSession $session): ProcedureInput
    {
        if ($this->scope !== $session) {
            throw new LogicException('Invalid procedure scope.');
        }
        $this->scope = null;

        return $this->input;
    }

    public function __serialize(): array
    {
        throw new LogicException('Transient procedure scope.');
    }

    public function __unserialize(array $data): void
    {
        throw new LogicException('Transient procedure scope.');
    }
}
