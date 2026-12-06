<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcasts a change in database-backup generation state to every connected
 * client. Sent when generation starts and when it finishes (success or failure)
 * so all users see the shared busy state flip in real time.
 *
 * Queued (ShouldBroadcast) so emitting never blocks the request or job thread on
 * Reverb I/O — the queue worker delivers it, typically within milliseconds.
 */
class BackupStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array  $state  Generation state — ['active' => bool, ...] — mirrors
     *                        DatabaseBackupService::generationState().
     */
    public function __construct(public readonly array $state) {}

    /**
     * Broadcast the state, swallowing transport errors. Realtime is best-effort:
     * a Reverb outage must never break a backup or leave the busy flag stuck
     * (clients still recover the true state from the index endpoint on reload).
     */
    public static function broadcastState(array $state): void
    {
        try {
            self::dispatch($state);
        } catch (\Throwable) {
            // best-effort
        }
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('entity.database-backups'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'backup.status';
    }

    public function broadcastWith(): array
    {
        return $this->state;
    }
}
