<?php

namespace App\Infrastructure\BusinessDatabase;

interface BusinessCredentialProvider
{
    public function identity(): BusinessConnectionIdentity;

    public function password(): string;
}
