<?php

namespace App\Providers;

use App\Modules\Identity\Otp\Adapters\LogSmsProvider;
use App\Modules\Identity\Otp\Contracts\SmsProvider;
use App\Modules\Moderation\Events\ListingDecisionMade;
use App\Modules\Moderation\Listeners\ReevaluateStorePublicationOnListingApproval;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsProvider::class, LogSmsProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(ListingDecisionMade::class, ReevaluateStorePublicationOnListingApproval::class);
    }
}
