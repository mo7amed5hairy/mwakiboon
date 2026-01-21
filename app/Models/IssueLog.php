<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IssueLog extends Model
{
    protected $table = 'issue_logs';

    // لو مفيش timestamps عادية (created_at و updated_at)
    public $timestamps = false;

    protected $fillable = [
       'transaction_id',
        'clinic_id',
        'sub_store_id',
        'transaction_type',
        'product_code',
        'quantity',
        'description',
        'logged_at',
    ];
}