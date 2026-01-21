<?php

namespace App\Events;

use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Log;

class WalletUpdated implements ShouldBroadcastNow
{
    use InteractsWithSockets, SerializesModels;

    public $employeeId;
    public $payload;

    public function __construct($employeeId, array $payload)
    {
        $this->employeeId = $employeeId;
        $this->payload = $payload;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('wallet.' . $this->employeeId);
    }

    public function broadcastAs()
    {
        return 'hello.wallet';
    }

    public function broadcastWith(): array
    {
           // هنا تقدر تعمل لوج قبل البث مباشرة
        Log::info("💸 Broadcasting WalletUpdated for employee {$this->employeeId}", $this->payload);

        return $this->payload;
    }
}
