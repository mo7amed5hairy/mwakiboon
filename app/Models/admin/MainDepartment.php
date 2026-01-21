<?php

namespace App\Models\admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MainDepartment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['department_name','added_by'];
}
