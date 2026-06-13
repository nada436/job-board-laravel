<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class JobTechnology extends Model
{
    use HasFactory;

    protected $table = 'job_technology';

    protected $fillable = ['job_id', 'technology_id'];
}
