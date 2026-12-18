<?php

namespace App\Business;

use App\Infrastructure\BusinessDatabase\BusinessDatabaseException;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;
use Throwable;

enum CommandOutcome: string
{
    case BeforeDispatch = 'before_dispatch';
    case Rejected = 'business_rejection';
    case RolledBack = 'rolled_back';
    case Committed = 'committed';
    case Unknown = 'unknown';
    case ResultFailed = 'committed_result_failed';

    /** Classify only exceptions from a BusinessCommand call. */
    public static function failure(Throwable $e): self
    {
        return match (true) {
            $e instanceof BusinessDatabaseException => $e->outcome,
            $e instanceof InvalidArgumentException, $e instanceof AuthorizationException => self::BeforeDispatch,
            default => self::Unknown,
        };
    }
}
