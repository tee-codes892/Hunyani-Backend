<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function employeeLinkedByUserId(): HasOne
    {
        return $this->hasOne(Employee::class, 'user_id');
    }

    /**
     * Resolved employee profile (HR same-id rows always set user_id in our API).
     */
    public function resolveEmployee(): ?Employee
    {
        return Employee::query()
            ->where(function ($q) {
                $q->where('user_id', $this->id)->orWhere('id', $this->id);
            })
            ->first();
    }
}
