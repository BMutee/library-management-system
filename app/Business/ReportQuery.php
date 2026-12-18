<?php

namespace App\Business;

use InvalidArgumentException;

final class ReportQuery
{
    public static function fetch(Procedure $procedure, #[\SensitiveParameter] array $arguments): ProcedureResult
    {
        if (! $procedure->report()) {
            throw new InvalidArgumentException('Incorrect procedure family.');
        }

        return ProcedureGateway::dispatch(new ProcedureInput($procedure, $arguments));
    }
}
