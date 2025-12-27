<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Patient extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'email',
        'password',
        'full_name',
        'phone_number',
        'date_of_birth',
        'gender',
        'address',
        'blood_type',
        'emergency_contact',
    ];

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
