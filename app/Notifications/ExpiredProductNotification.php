<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ExpiredProductNotification extends Notification
{
    use Queueable;

    public $product;

    public function __construct($product)
    {
        $this->product = $product;
    }

    public function via($notifiable)
    {
        return ['database', 'broadcast']; // عايزينها تتسجل وتتذاع مباشر
    }

    public function toArray($notifiable)
    {
        return [
            'clinic_id' => $this->product->clinic_id,
            'product_code' => $this->product->product_code,
            'expiration_date' => $this->product->expiration_date,
            'store_type' => $this->product->store_type,
            'type' => $this->product->type,
        ];
    }

    public function toBroadcast($notifiable)
    {
        
            Log::info("🔔 Broadcasting notification for product: {$this->product->product_code}");

        return new BroadcastMessage([
            'clinic_id' => $this->product->clinic_id,
            'product_code' => $this->product->product_code,
            'expiration_date' => $this->product->expiration_date,
            'store_type' => $this->product->store_type,
            'type' => $this->product->type,
        ]);
    }

    // دالة إضافية فقط لإرجاع رسالة نصية بالعربي
    public function getMessage()
    {
        $storeType = $this->product->store_type === 'main' ? 'المخزن الرئيسي' : 'المخزن الفرعي';
        $storeName = $this->product->store_name ?? 'غير معروف';
        $status = Carbon::parse($this->product->expiration_date)->lte(now()) ? 'انتهت صلاحيته' : 'قارب على الانتهاء';
        $date = Carbon::parse($this->product->expiration_date)->format('Y-m-d');

        return "⚠️ المنتج ({$this->product->product_code}) في $storeType ($storeName) $status بتاريخ $date";
    }
}
