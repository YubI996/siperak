<?php

namespace App\Providers;

use App\Models\Delivery;
use App\Models\Menu;
use App\Models\Recipient;
use App\Policies\DeliveryPolicy;
use App\Policies\MenuPolicy;
use App\Policies\RecipientPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Recipient::class => RecipientPolicy::class,
        Delivery::class => DeliveryPolicy::class,
        Menu::class => MenuPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();
    }
}
