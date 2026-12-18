<?php

namespace App\BusinessIdentity;

interface StaffVerifier
{
    public function inspect(CredentialReference $reference, ?\Closure $verified = null): StaffEvidence;
}
