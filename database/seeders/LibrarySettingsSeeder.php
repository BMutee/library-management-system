<?php

namespace Database\Seeders;

use App\Models\LibrarySetting;
use Illuminate\Database\Seeder;

class LibrarySettingsSeeder extends Seeder
{
    public function run(): void
    {
        LibrarySetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'library_name' => config('app.name', 'Panahi Library'),
                'welcome_message_en' => 'Manage your catalog, members, loans, and reservations in one place.',
                'welcome_message_fa' => 'فهرست کتاب‌ها، اعضا، امانت‌ها و رزروها را در یک جا مدیریت کنید.',
                'welcome_message_ps' => 'د کتابونو لړ، غړي، پورونه او ریزرفونه په یوه ځای کې اداره کړئ.',
                'loan_period_days' => 14,
                'max_active_loans' => 5,
            ],
        );
    }
}
