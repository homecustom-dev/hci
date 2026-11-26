<?php

namespace App\Providers;

use App\Models\Area;
use App\Models\Branch;
use App\Observers\AreaObserver;
use App\Observers\BranchObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Area::observe(AreaObserver::class);
        Branch::observe(BranchObserver::class);
    }
}