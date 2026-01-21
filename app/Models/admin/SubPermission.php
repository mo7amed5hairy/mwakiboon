<?php

namespace App\Models\admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubPermission extends Model
{
    use HasFactory,SoftDeletes;

    protected $fillable = [
        'sub_permission_name',
        'description',
    ];


}