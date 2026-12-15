<?php

namespace App\Modules\Negotiations\Events;

use App\Modules\Negotiations\Models\Negotiation;
use App\Modules\Negotiations\Models\NegotiationMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NegotiationMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Negotiation $negotiation,
        public readonly NegotiationMessage $message,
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
        return 'negotiation.message.sent';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $this->message->loadMissing([
            'sender',
            'attachedOrder',
            'attachedSuborder',
            'attachedListing.variant.product',
        ]);

        return [
            'negotiation_id' => $this->negotiation->public_id,
            'message' => [
                'id' => $this->message->public_id,
                'sender_role' => $this->message->sender_role,
                'sender_name' => $this->message->sender?->name,
                'body' => $this->message->body,
                'read_at' => $this->message->read_at?->toIso8601String(),
                'attached_order' => $this->message->attachedOrder ? [
                    'id' => $this->message->attachedOrder->public_id,
                    'order_number' => $this->message->attachedOrder->order_number,
                    'total_amount' => (float) $this->message->attachedOrder->total_amount,
                ] : null,
                'attached_suborder' => $this->message->attachedSuborder ? [
                    'id' => $this->message->attachedSuborder->public_id,
                    'suborder_number' => $this->message->attachedSuborder->suborder_number,
                    'total_amount' => (float) $this->message->attachedSuborder->total_amount,
                ] : null,
                'created_at' => $this->message->created_at?->toIso8601String(),
            ],
        ];
    }
}
