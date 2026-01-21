<?php

namespace App\Models\admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MainPermission extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'main_permissions';

    protected $fillable = ['permission_name', 'description', 'permission_value'];

    protected $casts = [
        'permission_name' => 'array',
    ];
}
