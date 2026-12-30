<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'avatar', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Social login accounts linked to this user.
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /**
     * Missing Box devices owned by this user.
     */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /**
     * Primary physical device ("Box") matched to this user.
     */
    public function box(): ?Device
    {
        return $this->devices()->where('is_virtual', false)->first();
    }

    /**
     * Determine whether this user can access firmware administration screens.
     */
    public function isAdmin(): bool
    {
        if ((int) $this->id === 1) {
            return true;
        }

        $raw = (string) env('ADMIN_EMAILS', 'user1@hotmail.com');
        $adminEmails = array_filter(array_map(
            static fn (string $email): string => strtolower(trim($email)),
            explode(',', $raw)
        ));

        return in_array(strtolower((string) $this->email), $adminEmails, true);
    }
}
