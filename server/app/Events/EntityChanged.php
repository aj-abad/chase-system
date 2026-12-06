<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EntityChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $endpoint,
        public readonly int|string $id,
        public readonly string $action = 'updated',
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("entity.{$this->endpoint}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'entity.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'endpoint' => $this->endpoint,
            'id' => $this->id,
            'action' => $this->action,
        ];
    }
}
