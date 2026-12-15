<?php

namespace App\Providers;

use App\Modules\Delivery\Contracts\DistanceCalculator;
use App\Modules\Delivery\Services\HaversineDistanceCalculator;
use App\Modules\Identity\Otp\Adapters\LogSmsProvider;
use App\Modules\Identity\Otp\Adapters\WhatsAppCloudSmsProvider;
use App\Modules\Identity\Otp\Contracts\SmsProvider;
use App\Modules\Moderation\Events\ListingDecisionMade;
use App\Modules\Moderation\Listeners\ReevaluateStorePublicationOnListingApproval;
use App\View\Composers\CustomerPortalComposer;
use App\View\Composers\StoreHeaderComposer;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('Support/helpers.php');

        $this->app->bind(SmsProvider::class, function ($app): SmsProvider {
            return match (config('services.otp.driver')) {
                'whatsapp' => $app->make(WhatsAppCloudSmsProvider::class),
                default => $app->make(LogSmsProvider::class),
            };
        });
        $this->app->bind(DistanceCalculator::class, HaversineDistanceCalculator::class);
        $this->app->scoped(StoreHeaderComposer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(ListingDecisionMade::class, ReevaluateStorePublicationOnListingApproval::class);

        View::composer(['store.layout.header', 'store.index', 'store.sections.*'], StoreHeaderComposer::class);
        View::composer(['customer.layouts.app', 'customer.components.sidebar'], CustomerPortalComposer::class);
    }
}
