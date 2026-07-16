<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // @role('admin') ... @endrole  — single or comma list
        Blade::if('role', function (string $roles) {
            $user = Auth::user();

            return $user && $user->hasAnyRole(array_map('trim', explode(',', $roles)));
        });

        // @admin ... @endadmin
        Blade::if('admin', fn () => Auth::check() && Auth::user()->isAdmin());
    }
}
