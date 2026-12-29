<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use App\Models\CulturalEvent;
use App\Models\Registration;
use App\Policies\CulturalEventPolicy;
use App\Policies\RegistrationPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        CulturalEvent::class => CulturalEventPolicy::class,
        Registration::class => RegistrationPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        //
    }
}
