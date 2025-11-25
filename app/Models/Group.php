<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'owner_id',
        'avatar',
        'privacy',
    ];

    /**
     * Get the owner of the group
     */
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Get all members of the group
     */
    public function members()
    {
        return $this->belongsToMany(User::class, 'group_members')
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }

    /**
     * Get only admin members
     */
    public function admins()
    {
        return $this->belongsToMany(User::class, 'group_members')
            ->wherePivot('role', 'admin')
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }

    /**
     * Check if user is member of the group
     */
    public function isMember($userId)
    {
        return $this->members()->where('user_id', $userId)->exists();
    }

    /**
     * Check if user is admin of the group
     */
    public function isAdmin($userId)
    {
        return $this->members()
            ->where('user_id', $userId)
            ->wherePivot('role', 'admin')
            ->exists();
    }

    /**
     * Check if user is owner of the group
     */
    public function isOwner($userId)
    {
        return $this->owner_id == $userId;
    }

    /**
     * Get all folders shared with this group
     */
    public function folders()
    {
        return $this->belongsToMany(Folder::class, 'group_folders')
            ->withPivot('shared_by', 'permission')
            ->withTimestamps();
    }

    /**
     * Get all files shared with this group
     */
    public function files()
    {
        return $this->belongsToMany(File::class, 'group_files')
            ->withPivot('shared_by', 'permission')
            ->withTimestamps();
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
}
