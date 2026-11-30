<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Only a signed-in super-admin (the `admin` session guard) can open the dashboard.
     * The default guard is not checked on purpose: club users and API tokens never get in.
     */
    protected function gate(): void
    {
        Gate::define('viewHorizon', function ($user = null): bool {
            return auth('admin')->check();
        });
    }

    /**
     * The vendor default is `Gate::check('viewHorizon', ...) || app()->environment('local')`,
     * which lets anonymous visitors into `/horizon` in the local environment. Overriding it
     * removes that shortcut so the gate above is the only rule, in every environment.
     */
    protected function authorization(): void
    {
        $this->gate();

        Horizon::auth(function ($request): bool {
            return Gate::check('viewHorizon', [$request->user()]);
        });
    }
}
