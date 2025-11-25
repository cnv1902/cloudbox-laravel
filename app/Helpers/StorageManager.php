<?php

namespace App\Helpers;

use App\Models\File;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StorageManager
{
    /**
     * Format date to Vietnam timezone
     */
    public static function formatDateVN($date, string $format = 'd/m/Y H:i'): string
    {
        if (!$date) {
            return '';
        }
        
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }
        
        return $date->timezone('Asia/Ho_Chi_Minh')->format($format);
    }
    /**
     * Get storage used by user in bytes
     */
    public static function getUserStorageUsed($userId): int
    {
        return File::where('user_id', $userId)
            ->where('is_trash', false)
            ->sum('size');
    }

    /**
     * Get storage used by user in MB
     */
    public static function getUserStorageUsedMB($userId): float
    {
        return round(self::getUserStorageUsed($userId) / 1024 / 1024, 2);
    }

    /**
     * Get total storage used in bytes
     */
    public static function getTotalStorageUsed(): int
    {
        return File::where('is_trash', false)->sum('size');
    }

    /**
     * Get total storage used in GB
     */
    public static function getTotalStorageUsedGB(): float
    {
        return round(self::getTotalStorageUsed() / 1024 / 1024 / 1024, 2);
    }

    /**
     * Get max storage allowed for user in bytes
     */
    public static function getUserMaxStorage($userId = null): ?int
    {
        // Nếu có userId, lấy từ subscription
        if ($userId) {
            $user = User::find($userId);
            if ($user) {
                $limitBytes = $user->getStorageLimitBytes();
                return $limitBytes > 0 ? $limitBytes : null;
            }
        }
        
        // Fallback to config
        $maxMB = config('cloody.storage.max_storage_per_user', 0);
        if ($maxMB <= 0) {
            return null; // Unlimited
        }
        return $maxMB * 1024 * 1024; // Convert MB to bytes
    }

    /**
     * Get max total storage in bytes
     */
    public static function getTotalMaxStorage(): ?int
    {
        $maxGB = config('cloody.storage.max_storage_total', 0);
        if ($maxGB <= 0) {
            return null; // Unlimited
        }
        return $maxGB * 1024 * 1024 * 1024; // Convert GB to bytes
    }

    /**
     * Check if user can upload file of given size
     */
    public static function canUserUpload($userId, int $fileSizeBytes): array
    {
        $maxStorage = self::getUserMaxStorage($userId);
        
        if ($maxStorage === null) {
            return ['allowed' => true, 'message' => ''];
        }

        $currentUsed = self::getUserStorageUsed($userId);
        $newTotal = $currentUsed + $fileSizeBytes;

        if ($newTotal > $maxStorage) {
            $usedGB = round($currentUsed / 1024 / 1024 / 1024, 2);
            $maxGB = round($maxStorage / 1024 / 1024 / 1024, 2);
            $fileMB = round($fileSizeBytes / 1024 / 1024, 2);
            
            return [
                'allowed' => false,
                'message' => "Đã vượt quá giới hạn lưu trữ. Bạn đã sử dụng {$usedGB} GB trong tổng số {$maxGB} GB. File này ({$fileMB} MB) sẽ vượt quá giới hạn của bạn.",
            ];
        }

        return ['allowed' => true, 'message' => ''];
    }

    /**
     * Check if system can accept new file
     */
    public static function canSystemAccept(int $fileSizeBytes): array
    {
        $maxStorage = self::getTotalMaxStorage();
        
        if ($maxStorage === null) {
            return ['allowed' => true, 'message' => ''];
        }

        $currentUsed = self::getTotalStorageUsed();
        $newTotal = $currentUsed + $fileSizeBytes;

        if ($newTotal > $maxStorage) {
            $usedGB = round($currentUsed / 1024 / 1024 / 1024, 2);
            $maxGB = round($maxStorage / 1024 / 1024 / 1024, 2);
            
            return [
                'allowed' => false,
                'message' => "System storage limit exceeded. Used {$usedGB} GB of {$maxGB} GB.",
            ];
        }

        return ['allowed' => true, 'message' => ''];
    }

    /**
     * Get storage statistics for user
     */
    public static function getUserStorageStats($userId): array
    {
        $used = self::getUserStorageUsed($userId);
        $max = self::getUserMaxStorage();
        
        return [
            'used_bytes' => $used,
            'used_mb' => round($used / 1024 / 1024, 2),
            'max_bytes' => $max,
            'max_mb' => $max ? round($max / 1024 / 1024, 2) : null,
            'percentage' => $max ? round(($used / $max) * 100, 2) : null,
            'available_bytes' => $max ? max(0, $max - $used) : null,
            'available_mb' => $max ? round(max(0, $max - $used) / 1024 / 1024, 2) : null,
        ];
    }
}

