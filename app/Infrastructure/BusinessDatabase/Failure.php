<?php

namespace App\Infrastructure\BusinessDatabase;

enum Failure: string
{
    case Unavailable = 'unavailable';
    case Configuration = 'configuration';
    case Tls = 'tls';
    case Fingerprint = 'fingerprint';
    case Credentials = 'credentials';
    case Authentication = 'authentication';
    case Denied = 'denied';
    case Constraint = 'constraint';
    case Timeout = 'lock_timeout';
    case Deadlock = 'deadlock';
    case ResultUnavailable = 'result_unavailable';
    case UnknownOutcome = 'unknown_outcome';
    case Missing = 'missing';
    case Conflict = 'conflict';
    case Validation = 'validation';
    case Identity = 'identity';
    case Unexpected = 'unexpected';
}
