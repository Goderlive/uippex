<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingSession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'session_date',
        'modality',
        'instructor',
        'duration_hours',
        'location',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'duration_hours' => 'decimal:2',
        ];
    }

    public function attendees(): HasMany
    {
        return $this->hasMany(TrainingAttendee::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
