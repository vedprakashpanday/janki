<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'is_active',
        'password',
        'passkey',
        'passkey_date',
        'reset_otp',
        'reset_otp_expires_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'passkey',
        'reset_otp',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at'    => 'datetime',
            'password'             => 'hashed',
            'is_active'            => 'boolean',
            'passkey_date'         => 'date:Y-m-d',
            'reset_otp_expires_at' => 'datetime',
        ];
    }

    /**
     * Per day sirf ek hi 6-digit passkey generate ya return karega.
     */
    public function getOrGenerateDailyPasskey(): string
    {
        $today = now()->toDateString();

        if (
            !empty($this->passkey) &&
            $this->passkey_date &&
            $this->passkey_date->toDateString() === $today
        ) {
            return (string) $this->passkey;
        }

        $newPasskey = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $this->forceFill([
            'passkey'      => $newPasskey,
            'passkey_date' => $today,
        ])->save();

        return $newPasskey;
    }

    // Tasks jo is Admin/Employee ne doosro ko diye
    public function tasksAssigned()
    {
        return $this->morphMany(Task::class, 'assigner');
    }

    // Admin portal ke global channel se jodne ke liye
    public function receivesBroadcastNotificationsOn()
    {
        return new \Illuminate\Broadcasting\PrivateChannel('global.user.admin.' . $this->id);
    }
}
