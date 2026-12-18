<?php

namespace App\Infrastructure\BusinessDatabase;

enum BusinessConnectionIdentity: string
{
    case Reassignment = 'lc024b_probe';
    case Admin = 'lc025_admin';
    case Librarian = 'lc025_librarian';
    case Finance = 'lc025_finance';
    case Catalog = 'lc025_catalog';
    case Reader = 'lc023_reader';
    case Auditor = 'lc023_audit';

    public function role(): string
    {
        return match ($this) {
            self::Admin => 'library_admin',
            self::Librarian => 'library_librarian',
            self::Finance => 'library_finance',
            self::Catalog => 'library_catalog_manager',
            self::Reader,self::Reassignment => 'library_analyst',self::Auditor => 'library_auditor'
        };
    }
}
