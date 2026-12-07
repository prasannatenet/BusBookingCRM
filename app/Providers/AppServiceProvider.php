<?php

namespace App\Providers;

use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap(config('amenities.morph_map'));
        View::composer('layouts.public', static function ($view): void {
            $view->with('companyProfile', CompanyProfile::query()->first());
        });
        View::composer('admin.layouts.app', static function ($view): void {
            $view->with('companyProfile', CompanyProfile::query()->first());
        });

        Gate::before(static function (User $user): ?bool {
            $role = $user->role;

            if ($role?->slug === 'admin' && $role->is_active) {
                return true;
            }

            return null;
        });
    }
}
