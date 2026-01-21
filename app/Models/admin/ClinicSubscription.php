<?php

namespace App\Models\admin;

use Illuminate\Database\Eloquent\Model;

class ClinicSubscription extends Model
{
protected $table = 'clinic_subscriptions';


protected $fillable = [
'clinic_id',
'subscription_start_date',
'subscription_end_date',
'subscription_amount',
'type',
'maintenance_fee',
'server_fee',
'contract_image',
];


protected $casts = [
'subscription_start_date' => 'date',
'subscription_end_date' => 'date',
'subscription_amount' => 'decimal:2',
'maintenance_fee' => 'decimal:2',
'server_fee' => 'decimal:2',
];


public function clinic()
{
return $this->belongsTo(Clinic::class);
}
}