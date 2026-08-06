<?php

namespace App\Models;

use App\Enums\Sex;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingAttendee extends Model
{
    protected $fillable = [
        'training_session_id',
        'user_id',
        'department_id',
        'full_name',
        'sex',
        'position_title',
    ];

    protected function casts(): array
    {
        return [
            'sex' => Sex::class,
        ];
    }

    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
