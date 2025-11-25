<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;

class AvatarHelper
{
    /**
     * Get avatar URL for user
     */
    public static function getAvatarUrl($avatarPath): ?string
    {
        if (!$avatarPath) {
            return null;
        }

        // If path already includes 'storage/', return as is
        if (strpos($avatarPath, 'storage/') === 0) {
            return asset($avatarPath);
        }

        // If path is just 'avatars/filename.jpg', add 'storage/'
        if (strpos($avatarPath, 'avatars/') === 0) {
            return asset('storage/' . $avatarPath);
        }

        // Default: assume it's a storage path
        return asset('storage/' . $avatarPath);
    }

    /**
     * Get default avatar URL
     */
    public static function getDefaultAvatar(): string
    {
        return asset('assets/images/user/1.jpg');
    }

    /**
     * Check if avatar file exists
     */
    public static function avatarExists($avatarPath): bool
    {
        if (!$avatarPath) {
            return false;
        }

        return Storage::disk('public')->exists($avatarPath);
    }
}

