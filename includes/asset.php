<?php
/**
 * Simple asset URL helper with cache-busting versioning.
 * Usage: <link rel="stylesheet" href="<?= asset_url('/NewFolder/path/to/file.css') ?>">
 */
if (!function_exists('asset_url')) {
    function asset_url(string $path): string {
        // Absolute external URLs: return as-is
        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }
        // Build absolute filesystem path for local assets
        $url = $path;
        try {
            $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim($_SERVER['DOCUMENT_ROOT'], '/') : '';
            if ($docRoot !== '' && isset($path[0]) && $path[0] === '/') {
                $fsPath = $docRoot . $path;
                if (@is_file($fsPath)) {
                    $ver = (string) @filemtime($fsPath);
                    if ($ver !== '' && $ver !== '0') {
                        $sep = (strpos($url, '?') !== false ? '&' : '?');
                        $url .= $sep . 'v=' . rawurlencode($ver);
                    }
                }
            }
        } catch (Throwable $e) {
            // Fail quietly and return the original path
        }
        return $url;
    }
}
