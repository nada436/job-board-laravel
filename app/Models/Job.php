<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'description',
        'responsibilities',
        'requirements',
        'benefits',
        'experience_level',
        'location',
        'work_type',
        'application_deadline',
        'status',
        'employer_id',
        'min_salary',
        'max_salary'
    ];

    protected $casts = [
        'status' => 'string',
        'experience_level' => 'string',
        'work_type' => 'string',
        'application_deadline' => 'date',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class, 'job_technology');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employer_id');
    }
}