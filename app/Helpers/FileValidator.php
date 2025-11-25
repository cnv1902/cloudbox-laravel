<?php

namespace App\Helpers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class FileValidator
{
    /**
     * Validate file extension and MIME type based on whitelist/blacklist
     */
    public static function validateFile(UploadedFile $file): array
    {
        $config = config('cloody.validation');
        $errors = [];

        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType();

        // Check extension whitelist
        if (!empty($config['allowed_extensions'])) {
            if (!in_array($extension, array_map('strtolower', $config['allowed_extensions']))) {
                $errors[] = "File extension '{$extension}' is not allowed. Allowed extensions: " . implode(', ', $config['allowed_extensions']);
            }
        }

        // Check extension blacklist
        if (!empty($config['blocked_extensions'])) {
            if (in_array($extension, array_map('strtolower', $config['blocked_extensions']))) {
                $errors[] = "File extension '{$extension}' is blocked for security reasons.";
            }
        }

        // Check MIME type whitelist
        if (!empty($config['allowed_mime_types'])) {
            if (!in_array($mimeType, $config['allowed_mime_types'])) {
                $errors[] = "File type '{$mimeType}' is not allowed. Allowed types: " . implode(', ', $config['allowed_mime_types']);
            }
        }

        // Check MIME type blacklist
        if (!empty($config['blocked_mime_types'])) {
            if (in_array($mimeType, $config['blocked_mime_types'])) {
                $errors[] = "File type '{$mimeType}' is blocked for security reasons.";
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Get max file size in KB from config
     */
    public static function getMaxFileSize(): int
    {
        return config('cloody.upload.max_file_size', 102400);
    }

    /**
     * Get max total size for batch upload in KB
     */
    public static function getMaxTotalSize(): int
    {
        return config('cloody.upload.max_total_size', 512000);
    }

    /**
     * Get max files per request
     */
    public static function getMaxFilesPerRequest(): int
    {
        return config('cloody.upload.max_files_per_request', 50);
    }
}

