<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\JobCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class JobPosting extends Model
{
    protected $fillable = [
        'hash',
        'title',
        'company',
        'location',
        'remote',
        'url',
        'source',
        'category',
        'score',
        'status',
        'notes',
        'posted_at',
        'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'remote' => 'boolean',
            'score' => 'integer',
            'category' => JobCategory::class,
            'status' => ApplicationStatus::class,
            'posted_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    public function scopeNuevas(Builder $query): Builder
    {
        return $query->where('status', ApplicationStatus::New);
    }

    public function scopeMinScore(Builder $query, int $min): Builder
    {
        return $query->where('score', '>=', $min);
    }

    public function scopeCategoria(Builder $query, JobCategory|string $category): Builder
    {
        $value = $category instanceof JobCategory ? $category->value : $category;

        return $query->where('category', $value);
    }
}
