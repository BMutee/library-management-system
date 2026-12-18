<?php

namespace App\BusinessIdentity;

use App\Infrastructure\BusinessDatabase\BusinessConnectionIdentity;

enum CredentialReference: string
{
    case Reassignment = 'test-reassignment';
    case Admin = 'integration-admin';
    case Librarian = 'integration-librarian';
    case Finance = 'integration-finance';
    case Catalog = 'integration-catalog';
    case Reader = 'integration-reader';
    case Audit = 'integration-audit';

    public function identity(): BusinessConnectionIdentity
    {
        return match ($this) {
            self::Reassignment => BusinessConnectionIdentity::Reassignment,
            self::Admin => BusinessConnectionIdentity::Admin,
            self::Librarian => BusinessConnectionIdentity::Librarian,
            self::Finance => BusinessConnectionIdentity::Finance,
            self::Catalog => BusinessConnectionIdentity::Catalog,
            self::Reader => BusinessConnectionIdentity::Reader,
            self::Audit => BusinessConnectionIdentity::Auditor,
        };
    }

    /** Provisioning expectations only. Never evidence of the live actor. */
    public function expectedStaffId(): string
    {
        return match ($this) {
            self::Reassignment => '14',
            self::Admin => '20',
            self::Librarian => '21',
            self::Finance => '22',
            self::Catalog => '23',
            self::Reader => '11',
            self::Audit => '12',
        };
    }
}
