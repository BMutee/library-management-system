<?php

namespace App\Http\Middleware;

use App\Models\LibrarySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $librarySettings = LibrarySetting::current();

        return [
            ...parent::share($request),
            'name' => $librarySettings->library_name,
            'library' => [
                'name' => $librarySettings->library_name,
                'logoUrl' => $librarySettings->logo_path
                    ? Storage::disk('public')->url($librarySettings->logo_path)
                    : null,
                'contactEmail' => $librarySettings->contact_email,
                'phone' => $librarySettings->phone,
                'address' => $librarySettings->address,
                'welcomeMessage' => match (app()->getLocale()) {
                    'fa' => $librarySettings->welcome_message_fa,
                    'ps' => $librarySettings->welcome_message_ps,
                    default => $librarySettings->welcome_message_en,
                },
                'loanPeriodDays' => $librarySettings->loan_period_days,
                'maxActiveLoans' => $librarySettings->max_active_loans,
            ],
            'locale' => app()->getLocale(),
            'direction' => in_array(app()->getLocale(), ['fa', 'ps'], true) ? 'rtl' : 'ltr',
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
