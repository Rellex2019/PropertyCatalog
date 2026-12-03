<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     */
    public function rootView(Request $request): string
    {
        if ($request->is('admin') || $request->is('admin/*')) {
            return 'admin';
        }

        return 'app';
    }

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
                'can_access_admin' => $request->user()?->canAccessAdmin() ?? false,
                'is_main_admin' => $request->user()?->isMainAdmin() ?? false,
            ],
            'seo' => [
                'siteName' => config('app.name', 'Ksenia Homes'),
                'siteUrl' => rtrim((string) config('app.url'), '/'),
            ],
            'legal' => config('legal'),
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}
