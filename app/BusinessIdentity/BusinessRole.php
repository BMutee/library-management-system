<?php

namespace App\BusinessIdentity;

enum BusinessRole: string
{
    case Admin = 'library_admin';
    case Librarian = 'library_librarian';
    case CatalogManager = 'library_catalog_manager';
    case Finance = 'library_finance';
    case Analyst = 'library_analyst';
    case Auditor = 'library_auditor';

    public function code(): string
    {
        return match ($this) {
            self::Admin => 'admin',self::Librarian => 'circulation',self::CatalogManager => 'catalog',
            self::Finance => 'finance',self::Analyst => 'reporting',self::Auditor => 'audit',
        };
    }
}
