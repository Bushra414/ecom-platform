<?php

namespace App\Modules\Delivery\Events;

use App\Modules\Delivery\Models\DeliveryAssignment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryAssignmentOffered implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $driverPublicId,
        public DeliveryAssignment $assignment,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('driver.'.$this->driverPublicId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'assignment.offered';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'assignment_id' => $this->assignment->public_id,
            'estimated_compensation' => (float) $this->assignment->estimated_compensation,
            'distance_to_pickup_km' => (float) $this->assignment->distance_to_pickup_km,
            'expires_at' => $this->assignment->expires_at?->toIso8601String(),
        ];
    }
}
