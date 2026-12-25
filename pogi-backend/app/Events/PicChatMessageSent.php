<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PicChatMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<string, mixed>  $message
     */
    public function __construct(
        public readonly string $threadId,
        public readonly array $message,
        public readonly ?string $recipientUserId = null
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel("pic-chat.thread.{$this->threadId}")];
        if (!empty($this->recipientUserId)) {
            $channels[] = new PrivateChannel("pic-chat.user.{$this->recipientUserId}");
        }
        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'pic-chat.message.sent';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'thread_id' => $this->threadId,
            'message' => $this->message,
        ];
    }
}
