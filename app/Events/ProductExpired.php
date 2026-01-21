<?php

namespace App\Events;

use Illuminate\Support\Facades\Auth;
use Illuminate\Queue\SerializesModels;
use App\Models\user\ExpirationNotification;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Support\Facades\Log;


class ProductExpired implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $channelType;
    public string $channelId;
    public string $type;
    public array $payload;
    public string $eventName; 

    public function __construct(string $channelType, $channelId, string $type, array $payload, string $eventName)
    {
        $this->channelType = $channelType;
        $this->channelId = $channelId;
        $this->type = $type;
        $this->payload = $payload;
        $this->eventName = $eventName;
        
          Log::info('🔥 ProductExpired Event Triggered', [
            'channel' => "{$channelType}.{$channelId}",
            'event' => $eventName,
            'payload' => $payload
        ]);
        
    }

    public function broadcastOn()
    {
        return new PrivateChannel("{$this->channelType}.{$this->channelId}");
    }

    public function broadcastAs()
    {
        return $this->eventName; 

    }

    public function broadcastWith(): array
    {
         Log::info('📡 Broadcasting On Channel', [
            'channel' => "{$this->channelType}.{$this->channelId}"
        ]);
        
        return [
            'type' => $this->type,
            'payload' => $this->payload,
        ];
    }
}
