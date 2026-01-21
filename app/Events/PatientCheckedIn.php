<?php

namespace App\Events;

use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class PatientCheckedIn implements ShouldBroadcastNow
{
    use InteractsWithSockets, SerializesModels;

    public $doctor_id;
    public $payload;

    public function __construct($doctor_id, array $payload)
    {
        $this->doctor_id = $doctor_id;
        $this->payload = $payload;

         // 🟢 اطبع لوج بمجرد إنشاء الحدث
        Log::info('📢 PatientCheckedIn event fired', [
            'doctor_id'   => $this->doctor_id,
            'payload'     => $this->payload,
        ]);
    }

    public function broadcastOn()
    {
        return new PrivateChannel('PatientCheckedIn.' . $this->doctor_id);
    }

    public function broadcastAs()
    {
        return 'PatientCheckedIn';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
