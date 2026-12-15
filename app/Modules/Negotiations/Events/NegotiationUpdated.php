<?php

namespace App\Modules\Negotiations\Events;

use App\Modules\Negotiations\Models\Negotiation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NegotiationUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Negotiation $negotiation,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('negotiations.'.$this->negotiation->public_id),
        ];

        $merchantPublicId = $this->negotiation->merchant?->public_id;
        if (! empty($merchantPublicId)) {
            $channels[] = new PrivateChannel('merchant.'.$merchantPublicId.'.negotiations');
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'negotiation.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'negotiation_id' => $this->negotiation->public_id,
            'status' => $this->negotiation->status?->value ?? (string) $this->negotiation->status,
            'is_interactable' => $this->negotiation->isInteractable(),
            'last_offer_by' => $this->negotiation->last_offer_by,
            'proposed_unit_price' => $this->negotiation->proposed_unit_price !== null
                ? (float) $this->negotiation->proposed_unit_price
                : null,
            'accepted_unit_price' => $this->negotiation->accepted_unit_price !== null
                ? (float) $this->negotiation->accepted_unit_price
                : null,
            'updated_at' => $this->negotiation->updated_at?->toIso8601String(),
        ];
    }
}
