<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\LibrarySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class LibrarySettingsController extends Controller
{
    public function edit(): Response
    {
        $settings = LibrarySetting::current();

        return Inertia::render('settings/library', [
            'settings' => [
                ...$settings->only([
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
                ]),
                'logo_url' => $settings->logo_path
                    ? Storage::disk('public')->url($settings->logo_path)
                    : null,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'library_name' => ['required', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'welcome_message_en' => ['nullable', 'string', 'max:500'],
            'welcome_message_fa' => ['nullable', 'string', 'max:500'],
            'welcome_message_ps' => ['nullable', 'string', 'max:500'],
            'loan_period_days' => ['required', 'integer', 'between:1,60'],
            'max_active_loans' => ['required', 'integer', 'between:1,50'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        $settings = LibrarySetting::current();
        $oldLogoPath = $settings->logo_path;
        unset($data['logo'], $data['remove_logo']);

        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')?->storePublicly('library', 'public');

            if (! is_string($logoPath)) {
                throw new RuntimeException('The library logo could not be saved.');
            }

            $data['logo_path'] = $logoPath;
        } elseif ($request->boolean('remove_logo')) {
            $data['logo_path'] = null;
        }

        $settings->fill($data)->saveOrFail();

        if ($oldLogoPath !== null && $oldLogoPath !== $settings->logo_path) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Library settings saved.'),
        ]);

        return to_route('library-settings.edit');
    }
}
