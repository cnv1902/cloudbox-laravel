<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $avatar
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $bio
 * @property bool $is_admin
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Group> $groups
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Group> $ownedGroups
 * @property-read \Illuminate\Database\Eloquent\Collection<int, File> $files
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Folder> $folders
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'avatar',
        'phone',
        'address',
        'bio',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Get avatar URL
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if (!$this->avatar) {
            return null;
        }

        // Ensure path includes 'storage/' prefix
        if (strpos($this->avatar, 'storage/') === 0) {
            return asset($this->avatar);
        }

        return asset('storage/' . $this->avatar);
    }

    /**
     * Get all files owned by the user.
     */
    public function files()
    {
        return $this->hasMany(File::class);
    }

    /**
     * Get all folders owned by the user.
     */
    public function folders()
    {
        return $this->hasMany(Folder::class);
    }

    /**
     * Get files shared by this user.
     */
    public function sharedFiles()
    {
        return $this->hasMany(FileShare::class, 'shared_by');
    }

    /**
     * Get files shared with this user.
     */
    public function receivedShares()
    {
        return $this->hasMany(FileShare::class, 'shared_with');
    }

    /**
     * Get all groups owned by the user.
     * 
     * @return HasMany<Group>
     */
    public function ownedGroups(): HasMany
    {
        return $this->hasMany(Group::class, 'owner_id');
    }

    /**
     * Get all groups the user is a member of.
     * 
     * @return BelongsToMany<Group>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members')
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }

    /**
     * Get all subscriptions for the user.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Get the active subscription for the user.
     */
    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class)
            ->where('is_active', true)
            ->where('payment_status', 'paid')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->latest();
    }

    /**
     * Get current storage limit in GB based on active subscription
     */
    public function getStorageLimitGB(): float
    {
        $subscription = $this->activeSubscription;
        if ($subscription && $subscription->isValid()) {
            return $subscription->storage_gb;
        }
        // Default to 1GB for free plan
        return 1;
    }

    /**
     * Get current storage limit in bytes based on active subscription
     */
    public function getStorageLimitBytes(): int
    {
        return (int)($this->getStorageLimitGB() * 1024 * 1024 * 1024);
    }

    /**
     * Get all payments for the user.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
