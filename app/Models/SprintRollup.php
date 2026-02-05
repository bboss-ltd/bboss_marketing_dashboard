<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SprintRollup extends Model
{
    use HasFactory;

    protected $fillable = [
        'sprint_id',
        'bucket_at',
        'granularity',
        'scope_points',
        'done_points',
        'remaining_points',
        'cards_added',
        'cards_removed',
        'estimate_delta',
    ];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'sprint_id' => 'integer',
            'bucket_at' => 'datetime',
        ];
    }
}
