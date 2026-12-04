<?php

namespace App\Http\Middleware;

use App\Support\Navigation;
use Illuminate\Http\Request;
use Inertia\Middleware;

/** Props yang dibagikan ke SEMUA halaman Inertia (state bersama: user login, menu, flash). */
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $u = $request->user()?->loadMissing('warehouse');

        return array_merge(parent::share($request), [
            'appName' => config('app.name'),
            'csrf' => csrf_token(),
            'auth' => $u ? ['user' => [
                'name' => $u->name, 'role' => $u->roleSlug(), 'role_label' => $u->role_label, 'warehouse' => $u->warehouse?->name,
                'can' => [
                    'approve' => $u->can('setujui transfer'),
                ],
            ]] : null,
            'nav' => fn () => $u ? Navigation::for($u) : [],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ]);
    }
}
