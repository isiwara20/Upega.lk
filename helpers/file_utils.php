<?php
/**
 * Safe MIME type detection with complete fallbacks when PHP fileinfo extension (finfo_open) is disabled.
 */

if (!function_exists('safe_file_mime_type')) {
    function safe_file_mime_type(string $filePath, string $originalFilename = ''): string
    {
        if (!is_file($filePath) && !is_uploaded_file($filePath)) {
            return '';
        }

        // 1. Try finfo if available
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = @finfo_file($finfo, $filePath);
                @finfo_close($finfo);
                if (!empty($mime) && is_string($mime)) {
                    return strtolower(trim($mime));
                }
            }
        }

        // 2. Try mime_content_type if available
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($filePath);
            if (!empty($mime) && is_string($mime)) {
                return strtolower(trim($mime));
            }
        }

        // 3. Try getimagesize for images
        if (function_exists('getimagesize')) {
            $img = @getimagesize($filePath);
            if ($img && !empty($img['mime'])) {
                return strtolower(trim($img['mime']));
            }
        }

        // 4. Magic bytes detection for common documents (PDF, PNG, JPG, WebP, GIF)
        $fh = @fopen($filePath, 'rb');
        if ($fh) {
            $bytes = @fread($fh, 16);
            @fclose($fh);
            if (is_string($bytes)) {
                if (str_starts_with($bytes, '%PDF')) {
                    return 'application/pdf';
                }
                if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
                    return 'image/png';
                }
                if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
                    return 'image/jpeg';
                }
                if (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
                    return 'image/webp';
                }
                if (str_starts_with($bytes, 'GIF87a') || str_starts_with($bytes, 'GIF89a')) {
                    return 'image/gif';
                }
            }
        }

        // 5. Extension fallback based on original filename or file path
        $name = $originalFilename !== '' ? $originalFilename : $filePath;
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            default => 'application/octet-stream',
        };
    }
}
