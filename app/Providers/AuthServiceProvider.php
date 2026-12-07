<?php

namespace App\Providers;

use App\Models\Donasi;
use App\Models\Mustahik;
use App\Models\Muzaki;
use App\Models\Penyaluran;
use App\Models\Program;
use App\Policies\DonasiPolicy;
use App\Policies\MustahikPolicy;
use App\Policies\MuzakiPolicy;
use App\Policies\PenyaluranPolicy;
use App\Policies\ProgramPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Muzaki::class => MuzakiPolicy::class,
        Mustahik::class => MustahikPolicy::class,
        Donasi::class => DonasiPolicy::class,
        Penyaluran::class => PenyaluranPolicy::class,
        Program::class => ProgramPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::policy(Muzaki::class, MuzakiPolicy::class);
        Gate::policy(Mustahik::class, MustahikPolicy::class);
        Gate::policy(Donasi::class, DonasiPolicy::class);
        Gate::policy(Penyaluran::class, PenyaluranPolicy::class);
        Gate::policy(Program::class, ProgramPolicy::class);
    }
}