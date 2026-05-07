<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuizResult extends Model
{
    /** @use HasFactory<\Database\Factories\QuizResultFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'quiz_id',
        'quiz_title',
        'user_id',
        'user_email',
        'score',
        'answers',
        'completed_at',
    ];

    protected $casts = [
        'score' => 'integer',
        'answers' => 'array',
        'completed_at' => 'datetime',
    ];
}
