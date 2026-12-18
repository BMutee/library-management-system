<?php

namespace App\BusinessIdentity;

final readonly class StaffEvidence
{
    public function __construct(
        public CredentialReference $reference,
        public ?string $staffId,
        public ?string $roleCode,
        public ?bool $mappingActive,
        public ?bool $staffActive,
        public bool $grantsMatch,
    ) {}
}
