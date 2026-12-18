<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function verifyTarget(): void
    {
        if (DB::getDefaultConnection() !== 'sqlite' || DB::connection()->getDriverName() !== 'sqlite') {
            throw new LogicException('SQLite required for application identity infrastructure.');
        }
        $path = DB::selectOne('PRAGMA database_list')->file;
        $memory = app()->runningUnitTests() && DB::connection()->getDatabaseName() === ':memory:' && $path === '';
        if (! $memory && ($path === '' || realpath($path) !== realpath(database_path('database.sqlite')))) {
            throw new LogicException('Unexpected SQLite file.');
        }
    }

    public function up(): void
    {
        $this->verifyTarget();
        DB::transaction(function () {
            DB::statement('ALTER TABLE users ADD COLUMN suspended_at DATETIME NULL');
            DB::statement(<<<'SQL'
                CREATE TABLE staff_bindings (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NOT NULL,
                    staff_id TEXT NOT NULL,
                    credential_ref TEXT NOT NULL,
                    expected_role TEXT NOT NULL,
                    status TEXT NOT NULL DEFAULT 'inactive',
                    revoked_at DATETIME,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    CONSTRAINT fk_binding_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
                    CONSTRAINT uq_binding_user UNIQUE(user_id),
                    CONSTRAINT uq_binding_staff UNIQUE(staff_id),
                    CONSTRAINT uq_binding_ref UNIQUE(credential_ref),
                    CONSTRAINT ck_binding_staff CHECK (
                        length(staff_id) BETWEEN 1 AND 20 AND staff_id NOT GLOB '*[^0-9]*'
                        AND substr(staff_id,1,1) <> '0'
                        AND (length(staff_id)<20 OR staff_id <= '18446744073709551615')),
                    CONSTRAINT ck_binding_ref CHECK (length(credential_ref) BETWEEN 1 AND 64 AND credential_ref NOT GLOB '*[^a-z0-9_-]*'),
                    CONSTRAINT ck_binding_role CHECK (expected_role IN ('library_admin','library_librarian',
                        'library_catalog_manager','library_finance','library_analyst','library_auditor')),
                    CONSTRAINT ck_binding_state CHECK (status IN ('active','inactive','revoked') AND
                        ((status='revoked') = (revoked_at IS NOT NULL)))
                )
            SQL);
        });
    }

    public function down(): void
    {
        $this->verifyTarget();
        DB::transaction(function () {
            DB::statement('DROP TABLE staff_bindings');
            DB::statement('ALTER TABLE users DROP COLUMN suspended_at');
        });
    }
};
