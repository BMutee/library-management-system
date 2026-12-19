<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LibrarySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LibrarySettingsTest extends TestCase
{
    use RefreshDatabase;

    private function pngUpload(): UploadedFile
    {
        $contents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rS8AAAAASUVORK5CYII=',
            true,
        );

        if ($contents === false) {
            throw new \LogicException('The embedded PNG fixture is invalid.');
        }

        return UploadedFile::fake()->createWithContent('library.png', $contents);
    }

    public function test_administrator_can_customize_library_profile_and_logo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->put(route('library-settings.update'), [
                'library_name' => 'Community Reading Room',
                'welcome_message_en' => 'Welcome, readers.',
                'welcome_message_fa' => 'خوانندگان عزیز، خوش آمدید.',
                'welcome_message_ps' => 'لوستونکو، ښه راغلاست.',
                'contact_email' => 'hello@example.invalid',
                'phone' => '+93 700 000 000',
                'address' => 'Main Street',
                'loan_period_days' => 21,
                'max_active_loans' => 4,
                'logo' => $this->pngUpload(),
            ])
            ->assertRedirect(route('library-settings.edit'));

        $settings = LibrarySetting::current();
        $this->assertSame('Community Reading Room', $settings->library_name);
        $this->assertSame(21, $settings->loan_period_days);
        $this->assertSame(4, $settings->max_active_loans);
        $this->assertSame('خوانندگان عزیز، خوش آمدید.', $settings->welcome_message_fa);
        Storage::disk('public')->assertExists($settings->logo_path);

        $this->get(route('library-settings.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/library')
                ->where('settings.library_name', 'Community Reading Room')
                ->where('settings.logo_url', Storage::disk('public')->url($settings->logo_path)),
            );
    }

    public function test_non_administrators_cannot_change_library_settings(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('library-settings.edit'))
            ->assertForbidden();
    }

    public function test_administrator_can_remove_the_current_library_logo(): void
    {
        Storage::fake('public');
        $settings = LibrarySetting::current();
        $settings->logo_path = 'library/current.png';
        $settings->save();
        Storage::disk('public')->put($settings->logo_path, 'image contents');

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->put(route('library-settings.update'), [
                'library_name' => $settings->library_name,
                'loan_period_days' => $settings->loan_period_days,
                'max_active_loans' => $settings->max_active_loans,
                'remove_logo' => '1',
            ])
            ->assertRedirect(route('library-settings.edit'));

        $this->assertNull(LibrarySetting::current()->logo_path);
        Storage::disk('public')->assertMissing('library/current.png');
    }

    public function test_locale_switch_persists_and_sets_right_to_left_for_persian(): void
    {
        $this->from(route('home'))
            ->post(route('locale.update'), ['locale' => 'fa'])
            ->assertRedirect(route('home'));

        $this->withCookie('locale', 'fa')
            ->get(route('home'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'fa')
                ->where('direction', 'rtl')
                ->where('library.name', 'Panahi Library'),
            );
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        $this->from(route('home'))
            ->post(route('locale.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }
}
