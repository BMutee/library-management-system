<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class StaffBinding extends Model
{
    protected $connection = 'sqlite';

    protected $guarded = ['*'];

    protected $hidden = ['staff_id', 'expected_role', 'credential_ref'];

    public function revoke(): void
    {
        $this->forceFill(['status' => 'revoked', 'revoked_at' => now()])->saveOrFail();
    }
}
