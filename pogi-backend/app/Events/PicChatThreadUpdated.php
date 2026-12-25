<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PicChatThreadUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<int, string>  $recipientUserIds
     */
    public function __construct(
        public readonly string $threadId,
        public readonly string $status,
        public readonly string $eventType = 'updated',
        public readonly array $recipientUserIds = []
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel("pic-chat.thread.{$this->threadId}")];
        foreach (array_unique(array_filter($this->recipientUserIds)) as $uid) {
            $channels[] = new PrivateChannel("pic-chat.user.{$uid}");
        }
        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'pic-chat.thread.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'thread_id' => $this->threadId,
            'status' => $this->status,
            'event_type' => $this->eventType,
        ];
    }
}
