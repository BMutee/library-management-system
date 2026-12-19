<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $library_name
 * @property string|null $logo_path
 * @property string|null $contact_email
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $welcome_message_en
 * @property string|null $welcome_message_fa
 * @property string|null $welcome_message_ps
 * @property int $loan_period_days
 * @property int $max_active_loans
 */
class LibrarySetting extends Model
{
    protected $fillable = [
        'library_name',
        'logo_path',
        'contact_email',
        'phone',
        'address',
        'welcome_message_en',
        'welcome_message_fa',
        'welcome_message_ps',
        'loan_period_days',
        'max_active_loans',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'loan_period_days' => 'integer',
            'max_active_loans' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'library_name' => config('app.name', 'Panahi Library'),
                'welcome_message_en' => 'A practical workspace for your catalog, members, loans, and reservations.',
                'welcome_message_fa' => 'فضایی ساده و کاربردی برای فهرست کتاب‌ها، اعضا، امانت‌ها و رزروهای کتابخانه شما.',
                'welcome_message_ps' => 'ستاسو د کتابتون د کتابونو، غړو، پورونو او ریزرفونو لپاره ساده کاري ځای.',
                'loan_period_days' => 14,
                'max_active_loans' => 5,
            ],
        );
    }
}
