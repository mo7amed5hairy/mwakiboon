<?php

namespace App\Models\user;


use Illuminate\Database\Eloquent\Model;

class ExpirationNotification extends Model
{
    protected $fillable = [
        'clinic_id',
        'product_code',
        'expiration_date',
        'store_type',
        'is_read',
    ];
}