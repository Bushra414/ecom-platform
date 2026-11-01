<?php

namespace App\Modules\Moderation\Events;

use App\Modules\Listings\Models\Listing;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ListingDecisionMade
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Listing $listing,
        public string $decision, // approved|rejected
        public ?string $reason = null
    ) {}
}
