<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyBindingMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleanup_migration_preserves_existing_legacy_bindings(): void
    {
        Schema::create('staff_bindings', function (Blueprint $table): void {
            $table->id();
        });
        DB::table('staff_bindings')->insert(['id' => 1]);

        $migration = require database_path('migrations/2026_12_19_000003_remove_legacy_staff_bindings.php');

        try {
            $migration->up();
            $this->fail('The cleanup migration should refuse to delete existing bindings.');
        } catch (\LogicException $exception) {
            $this->assertSame(
                'Cannot remove legacy staff bindings because records still exist. Export or remove them before migrating.',
                $exception->getMessage(),
            );
        }

        $this->assertDatabaseCount('staff_bindings', 1);
    }
}
